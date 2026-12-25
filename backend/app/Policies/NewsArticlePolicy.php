<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\NewsArticle;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class NewsArticlePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:NewsArticle');
    }

    public function view(AuthUser $authUser, NewsArticle $model): bool
    {
        return $authUser->can('View:NewsArticle');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:NewsArticle');
    }

    public function update(AuthUser $authUser, ?NewsArticle $model = null): bool
    {
        return $authUser->can('Update:NewsArticle');
    }

    public function delete(AuthUser $authUser, ?NewsArticle $model = null): bool
    {
        return $authUser->can('Delete:NewsArticle');
    }
}
