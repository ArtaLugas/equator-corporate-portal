<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Authorization is the route's `can:message.reply` middleware
 * (see MessageController::middleware) — not repeated here.
 */
class SendMessageReplyRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'subject' => ['required', 'string', 'max:191'],
            'reply_message' => ['required', 'string', 'min:2', 'max:10000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'reply_message' => 'reply message',
        ];
    }
}
