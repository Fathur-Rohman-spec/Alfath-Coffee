<?php

namespace App\Http\Controllers\Akun;

use App\Domain\Akun\Services\UserService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Akun\StoreUserRequest;
use App\Http\Requests\Akun\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class UserController extends Controller
{
    public function __construct(private readonly UserService $users) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate(['q' => ['nullable', 'string', 'max:100']]);

        return UserResource::collection($this->users->paginate($validated['q'] ?? null));
    }

    public function store(StoreUserRequest $request): UserResource
    {
        return new UserResource($this->users->create($request->validated()));
    }

    public function show(User $user): UserResource
    {
        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        return new UserResource($this->users->update($request->user(), $user, $request->validated()));
    }

    public function destroy(Request $request, User $user): Response
    {
        $this->users->delete($request->user(), $user);

        return response()->noContent();
    }
}
