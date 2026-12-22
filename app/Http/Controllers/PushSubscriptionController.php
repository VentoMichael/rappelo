<?php

namespace App\Http\Controllers;

use App\Actions\SendTestPush;
use App\Http\Requests\StorePushSubscriptionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

/**
 * Remembers the browsers and phones on which the artisan wants notifications.
 */
class PushSubscriptionController extends Controller
{
    public function store(StorePushSubscriptionRequest $request): Response
    {
        $request->user()->updatePushSubscription(
            $request->string('endpoint')->value(),
            $request->string('keys.p256dh')->value(),
            $request->string('keys.auth')->value(),
            $request->input('encoding') ?? 'aes128gcm',
        );

        return response()->noContent();
    }

    public function destroy(Request $request): Response
    {
        $request->validate(['endpoint' => ['required', 'string']]);

        $request->user()->deletePushSubscription($request->string('endpoint')->value());

        return response()->noContent();
    }

    public function test(Request $request, SendTestPush $sendTestPush): JsonResponse
    {
        return response()->json(['sent' => $sendTestPush->handle($request->user())['sent']]);
    }
}
