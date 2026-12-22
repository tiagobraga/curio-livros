<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

use Illuminate\Support\Str;

#[Fillable(['name', 'username', 'email', 'phone', 'avatar_url', 'password', 'role', 'library_id', 'reading_share_code', 'is_public_readings', 'reading_bio', 'profile_visibility'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected static function booted(): void
    {
        static::creating(function (User $user) {
            if (empty($user->username) && !$user->isPlaceholderQuickReader()) {
                $user->username = static::generateUniqueUsername($user->name ?: 'leitor');
            }
        });
    }

    public static function generateUniqueUsername(string $name, ?int $ignoreUserId = null): string
    {
        $base = Str::of($name)
            ->ascii()
            ->lower()
            ->replaceMatches('/[^a-z0-9]+/', '_')
            ->trim('_')
            ->value();

        if (strlen($base) < 3) {
            $base = 'leitor';
        }
        $base = substr($base, 0, 24);
        $candidate = $base;
        $counter = 1;

        while (
            \App\Support\ShareHelper::isReservedCode($candidate)
            || static::whereRaw('LOWER(username) = ?', [strtolower($candidate)])
                ->when($ignoreUserId, fn ($q) => $q->where('id', '!=', $ignoreUserId))
                ->exists()
        ) {
            $suffix = '_' . $counter;
            $candidate = substr($base, 0, 32 - strlen($suffix)) . $suffix;
            $counter++;
        }

        return $candidate;
    }

    public function isPlaceholderQuickReader(): bool
    {
        return str_ends_with(strtolower((string) $this->email), '@local.biblio.invalid');
    }

    public function canBeViewedBy(?User $viewer): bool
    {
        if ($this->isPlaceholderQuickReader()) {
            return false;
        }
        if ($viewer && (int) $viewer->id === (int) $this->id) {
            return true;
        }

        $visibility = $this->profile_visibility ?: 'public';
        if ($visibility === 'public') {
            return true;
        }
        if ($visibility === 'followers') {
            return $viewer ? $viewer->isFollowing($this) : false;
        }

        return false;
    }

    public function following()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'follower_id', 'following_id')->withTimestamps();
    }

    public function followers()
    {
        return $this->belongsToMany(User::class, 'user_follows', 'following_id', 'follower_id')->withTimestamps();
    }

    public function isFollowing(User $other): bool
    {
        if ((int) $this->id === (int) $other->id) {
            return false;
        }

        return $this->relationLoaded('following')
            ? $this->following->contains('id', $other->id)
            : $this->following()->where('users.id', $other->id)->exists();
    }

    public function notificationsInbox()
    {
        return $this->hasMany(UserNotification::class, 'user_id');
    }

    public function unreadNotificationsCount(): int
    {
        return $this->notificationsInbox()->whereNull('read_at')->count();
    }

    public function readingClubs()
    {
        return $this->belongsToMany(ReadingClub::class, 'reading_club_members')
            ->withPivot('role')
            ->withTimestamps();
    }

    public function borrowRequestsSent()
    {
        return $this->hasMany(BorrowRequest::class, 'requester_id');
    }

    public function apiTokens()
    {
        return $this->hasMany(PersonalApiToken::class);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_public_readings' => 'boolean',
        ];
    }

    /**
     * Get the libraries this user belongs to.
     */
    public function libraries()
    {
        return $this->belongsToMany(Library::class, 'library_user')->withPivot('role')->withTimestamps();
    }

    /**
     * Helper to get the first library for backward compatibility.
     */
    public function getLibraryAttribute()
    {
        return $this->libraries()->first();
    }

    /**
     * Get loans taken by this user (as borrower).
     */
    public function loans()
    {
        return $this->hasMany(Loan::class, 'user_id');
    }

    /**
     * Get loans processed by this user (as attendant).
     */
    public function issuedLoans()
    {
        return $this->hasMany(Loan::class, 'attendant_id');
    }

    // Role helpers
    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isCurator(): bool
    {
        return $this->role === 'curator' || $this->role === 'admin';
    }

    public function isManager(): bool
    {
        return in_array($this->role, ['admin', 'manager']) || $this->libraries()->where('library_user.role', 'manager')->exists();
    }

    public function isAttendant(): bool
    {
        return in_array($this->role, ['admin', 'manager', 'attendant']) || $this->libraries()->whereIn('library_user.role', ['manager', 'attendant'])->exists();
    }

    public function isLibraryUser(): bool
    {
        return !$this->isCurator() && !$this->isAttendant();
    }

    /**
     * Check if the current user can view/edit a target user based on role hierarchy.
     */
    public function canEditUser(User $target): bool
    {
        if ($this->isAdmin()) {
            return true;
        }
        if ($this->role === 'curator') {
            return true;
        }
        if ($this->role === 'manager' || $this->isManager()) {
            if (!in_array($target->role, ['user', 'attendant'])) {
                return false;
            }
            $myLibraryIds = $this->getManagedLibraryIds();
            $targetLibraryIds = $target->libraries()->pluck('libraries.id')->toArray();
            return !empty(array_intersect($myLibraryIds, $targetLibraryIds));
        }
        if ($this->role === 'attendant' || $this->isAttendant()) {
            if ($target->role !== 'user') {
                return false;
            }
            $myLibraryIds = $this->getStaffLibraryIds();
            $targetLibraryIds = $target->libraries()->pluck('libraries.id')->toArray();
            return !empty(array_intersect($myLibraryIds, $targetLibraryIds));
        }
        return false;
    }

    /**
     * Get the libraries where this user acts specifically as manager (or all active if admin/curator).
     */
    public function getManagedLibraries()
    {
        if ($this->isAdmin() || $this->isCurator()) {
            return Library::where('is_active', true)->orderBy('name', 'asc')->get();
        }

        return $this->libraries()
            ->where('library_user.role', 'manager')
            ->where('libraries.is_active', true)
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Get IDs of the libraries where this user acts specifically as manager (or all active if admin/curator).
     */
    public function getManagedLibraryIds(): array
    {
        if ($this->isAdmin() || $this->isCurator()) {
            return Library::where('is_active', true)->pluck('id')->toArray();
        }

        return $this->libraries()
            ->where('library_user.role', 'manager')
            ->where('libraries.is_active', true)
            ->pluck('libraries.id')
            ->toArray();
    }

    /**
     * Get the libraries where this user acts as manager or attendant (or all active if admin/curator).
     */
    public function getStaffLibraries()
    {
        if ($this->isAdmin() || $this->isCurator()) {
            return Library::where('is_active', true)->orderBy('name', 'asc')->get();
        }

        $userGlobalRole = $this->role;

        return $this->libraries()
            ->where(function ($q) use ($userGlobalRole) {
                $q->whereIn('library_user.role', ['manager', 'attendant']);
                if (in_array($userGlobalRole, ['manager', 'attendant'])) {
                    $q->orWhereNull('library_user.role');
                }
            })
            ->where('libraries.is_active', true)
            ->orderBy('name', 'asc')
            ->get();
    }

    /**
     * Get IDs of the libraries where this user acts as manager or attendant (or all active if admin/curator).
     */
    public function getStaffLibraryIds(): array
    {
        if ($this->isAdmin() || $this->isCurator()) {
            return Library::where('is_active', true)->pluck('id')->toArray();
        }

        $userGlobalRole = $this->role;

        return $this->libraries()
            ->where(function ($q) use ($userGlobalRole) {
                $q->whereIn('library_user.role', ['manager', 'attendant']);
                if (in_array($userGlobalRole, ['manager', 'attendant'])) {
                    $q->orWhereNull('library_user.role');
                }
            })
            ->where('libraries.is_active', true)
            ->pluck('libraries.id')
            ->toArray();
    }

    // Library-specific role checks
    public function isManagerOf($libraryId): bool
    {
        if ($this->isAdmin() || $this->isCurator()) {
            return true;
        }
        $lib = $this->relationLoaded('libraries') 
            ? $this->libraries->firstWhere('id', $libraryId)
            : $this->libraries()->where('libraries.id', $libraryId)->first();

        if (!$lib) {
            return false;
        }
        return ($lib->pivot->role ?? null) === 'manager';
    }

    public function isAttendantOf($libraryId): bool
    {
        if ($this->isAdmin() || $this->isCurator()) {
            return true;
        }
        $lib = $this->relationLoaded('libraries') 
            ? $this->libraries->firstWhere('id', $libraryId)
            : $this->libraries()->where('libraries.id', $libraryId)->first();

        if (!$lib) {
            return false;
        }
        return in_array($lib->pivot->role ?? null, ['manager', 'attendant']);
    }

    public function isLibraryUserOf($libraryId): bool
    {
        if ($this->isCurator()) {
            return false;
        }
        $lib = $this->relationLoaded('libraries') 
            ? $this->libraries->firstWhere('id', $libraryId)
            : $this->libraries()->where('libraries.id', $libraryId)->first();

        if (!$lib) {
            return false;
        }
        return ($lib->pivot->role ?? null) === 'user';
    }

    public function getRoleInLibrary($libraryId): ?string
    {
        if ($this->isAdmin()) return 'admin';
        if ($this->isCurator()) return 'curator';
        $lib = $this->relationLoaded('libraries') 
            ? $this->libraries->firstWhere('id', $libraryId)
            : $this->libraries()->where('libraries.id', $libraryId)->first();

        if ($lib) {
            return $lib->pivot->role ?: $this->role;
        }
        return null;
    }

    /**
     * Get IDs of active libraries where this user is owner or manager (or all active if admin).
     */
    public function getOwnedOrManagedLibraryIds(): array
    {
        if ($this->isAdmin()) {
            return Library::where('is_active', true)->pluck('id')->toArray();
        }

        $managedIds = $this->libraries()
            ->where('library_user.role', 'manager')
            ->where('libraries.is_active', true)
            ->pluck('libraries.id')
            ->toArray();

        $ownedIds = Library::where('owner_id', $this->id)
            ->where('is_active', true)
            ->pluck('id')
            ->toArray();

        return array_values(array_unique(array_merge($managedIds, $ownedIds)));
    }

    /**
     * Check if the user is owner or manager of a specific library (or global admin).
     */
    public function isOwnerOrManagerOf($libraryId): bool
    {
        if ($this->isAdmin()) {
            return true;
        }

        $lib = $this->relationLoaded('libraries')
            ? $this->libraries->firstWhere('id', $libraryId)
            : $this->libraries()->where('libraries.id', $libraryId)->first();

        if ($lib && ($lib->pivot->role ?? null) === 'manager') {
            return true;
        }

        return Library::where('id', $libraryId)->where('owner_id', $this->id)->exists();
    }

    /**
     * Get IDs of active libraries where this user can manage catalog entries (remove/add copies).
     * Admins and curators get all active libraries; managers, owners, and attendants get their assigned active libraries.
     */
    public function getCatalogManagementLibraryIds(): array
    {
        if ($this->isAdmin() || $this->isCurator()) {
            return Library::where('is_active', true)->pluck('id')->map(fn ($id) => (int) $id)->all();
        }

        $staffIds = $this->getStaffLibraryIds();
        $ownedIds = Library::where('owner_id', $this->id)
            ->where('is_active', true)
            ->pluck('id')
            ->toArray();

        return array_values(array_unique(array_map('intval', array_merge($staffIds, $ownedIds))));
    }

    /**
     * Check if the user can submit a public review/comment on the given catalog item.
     * Any authenticated user can review and share their readings.
     */
    public function canReviewItem(CentralItem $item): bool
    {
        return true;
    }

    /**
     * Get the user's reading statuses (want to read, reading, read).
     */
    public function readings()
    {
        return $this->hasMany(UserReading::class);
    }

    /**
     * Generate a unique public share code for the user's reading shelf.
     */
    public static function generateUniqueReadingShareCode(): string
    {
        do {
            $code = strtolower(\Illuminate\Support\Str::random(8));
            $exists = \App\Support\ShareHelper::isReservedCode($code)
                || static::whereRaw('LOWER(reading_share_code) = ?', [$code])->exists();
        } while ($exists);

        return $code;
    }

    /**
     * Get the user's primary library (first managed/staff library, or first associated library).
     */
    public function primaryLibrary(): ?Library
    {
        if ($this->isCurator()) {
            return null;
        }

        $staff = $this->getStaffLibraries();
        if ($staff->isNotEmpty()) {
            return $staff->first();
        }

        return $this->relationLoaded('libraries')
            ? $this->libraries->first()
            : $this->libraries()->first();
    }

    /**
     * Determine whether the UI should prioritize personal/private library language and layout.
     */
    public function isPersonalLibraryMode(): bool
    {
        if ($this->isCurator()) {
            return false;
        }

        if ($this->isLibraryUser()) {
            return true;
        }

        $staffLibraries = $this->getStaffLibraries();
        if ($staffLibraries->isEmpty()) {
            return true;
        }

        return $staffLibraries->every(
            fn (Library $lib) => empty($lib->library_type) || $lib->library_type === 'Pessoal'
        );
    }

    /**
     * Get the reviews submitted by this user.
     */
    public function reviews()
    {
        return $this->hasMany(BookReview::class);
    }
}
