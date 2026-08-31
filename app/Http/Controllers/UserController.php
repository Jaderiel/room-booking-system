<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUserRequest;
use App\Http\Requests\UpdateUserRequest;
use App\Models\User;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;
use Inertia\Response;

class UserController extends Controller
{
    use AuthorizesRequests;

    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $users = User::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->when($request->role && $request->role !== 'all', fn ($q) => $q->where('role', $request->role))
            ->when($request->status && $request->status !== 'all', fn ($q) => $q->where('status', $request->status))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('Users/Index', [
            'users' => $users,
            'filters' => $request->only('search', 'role', 'status'),
        ]);
    }

    public function create(): Response
    {
        $this->authorize('create', User::class);

        return Inertia::render('Users/Create');
    }

    public function store(StoreUserRequest $request): \Illuminate\Http\RedirectResponse
    {
        User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => $request->role,
            'status' => $request->status,
        ]);

        return redirect()->route('users.index')->with('success', 'User created successfully.');
    }

    public function show(User $user): Response
    {
        $this->authorize('view', $user);

        $user->loadCount([
            'bookings',
            'bookings as upcoming_bookings_count' => fn ($q) => $q->where('status', 'confirmed')->where('booking_date', '>=', now()->format('Y-m-d')),
            'bookings as completed_bookings_count' => fn ($q) => $q->where('status', 'completed'),
            'bookings as cancelled_bookings_count' => fn ($q) => $q->where('status', 'cancelled'),
        ]);

        $recentBookings = $user->bookings()
            ->with('room:id,name,room_number')
            ->orderByDesc('booking_date')
            ->orderByDesc('start_time')
            ->limit(5)
            ->get();

        return Inertia::render('Users/Show', [
            'user' => $user,
            'recentBookings' => $recentBookings,
        ]);
    }

    public function edit(User $user): Response
    {
        $this->authorize('update', $user);

        return Inertia::render('Users/Edit', [
            'user' => $user,
            'isSelf' => auth()->id() === $user->id,
        ]);
    }

    public function update(UpdateUserRequest $request, User $user): \Illuminate\Http\RedirectResponse
    {
        $user->update($request->validated());

        return redirect()->route('users.index')->with('success', 'User updated successfully.');
    }
}