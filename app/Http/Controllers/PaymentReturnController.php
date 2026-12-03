<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\View\View;

class PaymentReturnController extends Controller
{
    /**
     * Where SingaPay sends the payer after paying or after the link expires. It only offers a way back to the app;
     * the order itself is settled by the webhook, so nothing here is trusted or looked up.
     */
    public function __invoke(Request $request, int $order): View
    {
        return view('payment-return', [
            'isPaid' => $request->query('hasil') === 'berhasil',
            'appLink' => "readora://payment-status/{$order}",
        ]);
    }
}
