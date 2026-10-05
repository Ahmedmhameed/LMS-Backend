<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\SearchUsersRequest;
use App\Http\Resources\UserResource;
use App\Services\Messaging\MessagingService;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserSearchController extends Controller
{
    public function __construct(
        protected MessagingService $messagingService
    ) {}

    public function search(SearchUsersRequest $request): AnonymousResourceCollection
    {
        $users = $this->messagingService->searchMessagingEligibleUsers(
            $request->user(),
            $request->input('q'),
            $request->integer('per_page', 15)
        );

        return UserResource::collection($users);
    }
}
