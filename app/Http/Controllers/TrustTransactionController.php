<?php

namespace App\Http\Controllers;

use App\Actions\DepositTrust;
use App\Actions\WithdrawTrust;
use App\Enums\TrustTransactionType;
use App\Exceptions\InvalidTrustTransactionException;
use App\Http\Requests\StoreTrustTransactionRequest;
use App\Models\TrustHolder;
use Illuminate\Http\RedirectResponse;

class TrustTransactionController extends Controller
{
    public function store(StoreTrustTransactionRequest $request, TrustHolder $holder): RedirectResponse
    {
        $data = $request->validated();
        $type = TrustTransactionType::from($data['type']);

        try {
            if ($type === TrustTransactionType::Deposit) {
                (new DepositTrust)->execute(
                    $holder->id,
                    (float) $data['amount'],
                    $data['transacted_at'],
                    $data['note'] ?? null,
                );
            } else {
                (new WithdrawTrust)->execute(
                    $holder->id,
                    (float) $data['amount'],
                    $data['transacted_at'],
                    $data['note'] ?? null,
                );
            }
        } catch (InvalidTrustTransactionException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()->route('amanat.show', $holder)->with('status', 'Trust transaction recorded.');
    }
}
