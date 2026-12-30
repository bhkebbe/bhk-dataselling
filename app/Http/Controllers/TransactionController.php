<?php

namespace App\Http\Controllers;

use App\Models\AirtimeToCashTransaction;
use App\Models\AirtimeTransaction;
use App\Models\DataTransaction;
use App\Models\ElectricityTransaction;
use App\Models\EpinTransaction;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TransactionController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        $type = $request->input('type', 'all');
        $status = $request->input('status', 'all');
        $search = trim($request->input('search', ''));

        /*
        |--------------------------------------------------------------------------
        | AIRTIME
        |--------------------------------------------------------------------------
        */

        $airtimeQuery = AirtimeTransaction::query()
            ->where('user_id', $user->id);

        if ($status !== 'all') {
            $airtimeQuery->where('status', $status);
        }

        if ($search !== '') {
            $airtimeQuery->where(function ($query) use ($search) {
                $query->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'phone_number',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'network',
                    'like',
                    "%{$search}%"
                );
            });
        }

        $airtimeTransactions = in_array($type, [
            'data',
            'airtime-to-cash',
            'electricity',
            'epin',
        ])
            ? collect()
            : $airtimeQuery
                ->latest()
                ->paginate(
                    20,
                    ['*'],
                    'airtime_page'
                )
                ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | DATA
        |--------------------------------------------------------------------------
        */

        $dataQuery = DataTransaction::query()
            ->where('user_id', $user->id);

        if ($status !== 'all') {
            $dataQuery->where('status', $status);
        }

        if ($search !== '') {
            $dataQuery->where(function ($query) use ($search) {
                $query->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'phone_number',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'network',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'plan',
                    'like',
                    "%{$search}%"
                );
            });
        }

        $dataTransactions = in_array($type, [
            'airtime',
            'airtime-to-cash',
            'electricity',
            'epin',
        ])
            ? collect()
            : $dataQuery
                ->latest()
                ->paginate(
                    20,
                    ['*'],
                    'data_page'
                )
                ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | AIRTIME TO CASH
        |--------------------------------------------------------------------------
        */

        $airtimeToCashQuery = AirtimeToCashTransaction::query()
            ->where('user_id', $user->id);

        if ($status !== 'all') {
            $airtimeToCashQuery->where('status', $status);
        }

        if ($search !== '') {
            $airtimeToCashQuery->where(function ($query) use ($search) {
                $query->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'phone_number',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'network',
                    'like',
                    "%{$search}%"
                );
            });
        }

        $airtimeToCashTransactions = in_array($type, [
            'airtime',
            'data',
            'electricity',
            'epin',
        ])
            ? collect()
            : $airtimeToCashQuery
                ->latest()
                ->paginate(
                    20,
                    ['*'],
                    'airtime_to_cash_page'
                )
                ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | ELECTRICITY
        |--------------------------------------------------------------------------
        */

        $electricityQuery = ElectricityTransaction::query()
            ->where('user_id', $user->id);

        if ($status !== 'all') {
            $electricityQuery->where('status', $status);
        }

        if ($search !== '') {
            $electricityQuery->where(function ($query) use ($search) {
                $query->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'meter_number',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'disco',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'meter_type',
                    'like',
                    "%{$search}%"
                );
            });
        }

        $electricityTransactions = in_array($type, [
            'airtime',
            'data',
            'airtime-to-cash',
            'epin',
        ])
            ? collect()
            : $electricityQuery
                ->latest()
                ->paginate(
                    20,
                    ['*'],
                    'electricity_page'
                )
                ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | E-PIN
        |--------------------------------------------------------------------------
        */

        $epinQuery = EpinTransaction::query()
            ->where('user_id', $user->id);

        if ($status !== 'all') {
            $epinQuery->where('status', $status);
        }

        if ($search !== '') {
            $epinQuery->where(function ($query) use ($search) {
                $query->where(
                    'reference',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'exam_type',
                    'like',
                    "%{$search}%"
                )
                ->orWhere(
                    'product',
                    'like',
                    "%{$search}%"
                );
            });
        }

        $epinTransactions = in_array($type, [
            'airtime',
            'data',
            'airtime-to-cash',
            'electricity',
        ])
            ? collect()
            : $epinQuery
                ->latest()
                ->paginate(
                    20,
                    ['*'],
                    'epin_page'
                )
                ->withQueryString();


        /*
        |--------------------------------------------------------------------------
        | ROLE-BASED VIEW
        |--------------------------------------------------------------------------
        |
        | Customer keeps:
        | resources/views/transactions/index.blade.php
        |
        | Agent gets:
        | resources/views/agent/transactions/index.blade.php
        |
        */

        $view = $user->role === 'agent'
            ? 'agent.transactions.index'
            : 'transactions.index';


        /*
        |--------------------------------------------------------------------------
        | SEND EVERYTHING TO VIEW
        |--------------------------------------------------------------------------
        */

        return view($view, compact(
            'user',
            'airtimeTransactions',
            'dataTransactions',
            'airtimeToCashTransactions',
            'electricityTransactions',
            'epinTransactions',
            'type',
            'status',
            'search'
        ));
    }
}