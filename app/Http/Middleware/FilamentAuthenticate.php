<?php

namespace App\Http\Middleware;

use Filament\Facades\Filament;
use Filament\Http\Middleware\Authenticate;
use Filament\Notifications\Notification;
use Illuminate\Http\Exceptions\HttpResponseException;

// ---------------------------
// Logowanie do panelu Filament. Agenci noskiem logują się tym samym guardem co panel,
// a domyślny middleware Filamenta daje kontu bez dostępu (canAccessPanel) twarde 403.
// Do tego /admin/login przy aktywnej sesji odsyła na /admin, więc nie da się
// przelogować na konto panelu. Tu takie konto wylogowujemy i wracamy do logowania
// panelu z komunikatem.
// ---------------------------
class FilamentAuthenticate extends Authenticate
{
    protected function authenticate($request, array $guards): void
    {
        $guard = Filament::auth();
        $user = $guard->user();

        if ($user && ! $user->canAccessPanel(Filament::getCurrentOrDefaultPanel())) {
            $guard->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            // ** Powiadomienie dopiero po invalidate() - inaczej zniknęłoby razem z sesją
            Notification::make()
                ->title('To konto nie ma dostępu do panelu')
                ->body('Wylogowaliśmy Cię. Zaloguj się kontem administracyjnym.')
                ->warning()
                ->send();

            throw new HttpResponseException(redirect()->to(Filament::getLoginUrl()));
        }

        parent::authenticate($request, $guards);
    }
}
