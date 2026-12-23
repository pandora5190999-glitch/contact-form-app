<?php

namespace App\Policies;

use App\Models\Contact;
use App\Models\User;

class ContactPolicy
{
    // お問い合わせ一覧の閲覧
    public function viewAny(User $user): bool
    {
        return true;
    }

    // お問い合わせ詳細の閲覧
    public function view(User $user, Contact $contact): bool
    {
        return true;
    }

    // お問い合わせの削除
    public function delete(User $user, Contact $contact): bool
    {
        return true;
    }

    // CSVエクスポート
    public function export(User $user): bool
    {
        return true;
    }
}
