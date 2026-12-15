<?php

namespace App\Modules\Payments\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;
use Throwable;

class CheckoutCreationFailed extends RuntimeException
{
    public const USER_MESSAGE = 'Could not start payment. Your order is still pending; please try again.';

    public function __construct(Throwable $previous)
    {
        parent::__construct('Could not create payment checkout.', 0, $previous);
    }

    public function render(Request $request): JsonResponse|RedirectResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['message' => self::USER_MESSAGE], 502);
        }

        return redirect()
            ->route('payments.pending')
            ->with('error', self::USER_MESSAGE);
    }
}
