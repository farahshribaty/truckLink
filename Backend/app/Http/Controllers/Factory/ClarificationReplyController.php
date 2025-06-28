<?php

namespace App\Http\Controllers\Factory;

use App\Helpers\ResponseHelper;
use App\Http\Controllers\Controller;
use App\Http\Requests\Factory\ClarificationReplyRequest;
use App\Http\Resources\Factory\ClarificationReplyResource;
use App\Services\ClarificationService;

class ClarificationReplyController extends Controller
{

    public function __construct(protected ClarificationService $service){}

    public function submitClarificationReply(ClarificationReplyRequest $request)
    {
        try {
            $factory_id = auth('factory')->user()->factory->id;
            $reply = $this->service->submit($request->validated() , $factory_id);
            return ResponseHelper::success('messages.clarification_reply_sent',new ClarificationReplyResource($reply));

        } catch (\Exception $e) {
            return ResponseHelper::error('messages.default_error', errors: $e->getMessage());
        }
    }
}
