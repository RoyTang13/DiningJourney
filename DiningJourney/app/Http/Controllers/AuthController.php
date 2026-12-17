<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\View\View;

class AuthController extends Controller
{
    public function showRegister(): View
    {
        return view('auth.register');
    }

    public function register(Request $request): RedirectResponse
    {
        // Sequence diagram: validateInput(userDetails), then getUser(email).
        $userDetails = $this->validateRegistrationInput($request);

        if (User::getUser($userDetails['email']) !== null) {
            return $this->showRegistrationError($request, 'An account already exists for that email address.');
        }

        try {
            // Sequence diagram: hashPassword(password), then createUser(userDetails).
            User::createUser($userDetails);
        } catch (QueryException) {
            // The database unique index also protects against a concurrent registration.
            return $this->showRegistrationError($request, 'We could not create your account. Please try again.');
        }

        // Sequence diagram: redirectToLogin().
        return redirect()->route('login')->with('status', 'Your account is ready. Please log in.');
    }

    /** @return array{name: string, email: string, password: string} */
    private function validateRegistrationInput(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
    }

    private function showRegistrationError(Request $request, string $message): RedirectResponse
    {
        return back()->withErrors(['email' => $message])->onlyInput('name', 'email');
    }

    public function showLogin(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        // Sequence diagram: validateInput(credentials).
        $credentials = $this->validateLoginInput($request);

        // Sequence diagram: getUser(email). The model owns the database lookup.
        $user = User::getUser($credentials['email']);

        if ($user === null) {
            return $this->showLoginError($request, 'No account was found for that email address.');
        }

        // Sequence diagram: verifyPassword(password).
        if (! $this->verifyPassword($credentials['password'], $user)) {
            return $this->showLoginError($request, 'The password is incorrect.');
        }

        // Sequence diagram: createUserSession(), then redirectToDashboard().
        $this->createUserSession($request, $user);

        return redirect()->intended(route('home'));
    }

    /**
     * Validate the credentials supplied by the login view.
     *
     * @return array{email: string, password: string}
     */
    private function validateLoginInput(Request $request): array
    {
        return $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);
    }

    private function verifyPassword(string $password, User $user): bool
    {
        return Hash::check($password, $user->password);
    }

    private function createUserSession(Request $request, User $user): void
    {
        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();
    }

    private function showLoginError(Request $request, string $message): RedirectResponse
    {
        return back()->withErrors(['email' => $message])->onlyInput('email');
    }

    public function logout(Request $request): RedirectResponse
    {
        // Sequence diagram: logoutUser(), invalidateSession(), regenerateToken().
        $this->logoutUser();
        $this->invalidateSession($request);
        $this->regenerateToken($request);

        return redirect()->route('login');
    }

    private function logoutUser(): void
    {
        Auth::logout();
    }

    private function invalidateSession(Request $request): void
    {
        $request->session()->invalidate();
    }

    private function regenerateToken(Request $request): void
    {
        $request->session()->regenerateToken();
    }

    public function showForgotPassword(): View
    {
        return view('auth.forgot-password');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        // Sequence diagram: validateInput(email), then getUser(email).
        $email = $this->validateResetLinkEmail($request);
        $user = User::getUser($email);

        if ($user === null) {
            return $this->showResetLinkError($request, 'No account was found for that email address.');
        }

        // Laravel's password broker securely generates, persists, and mails the token.
        $status = $this->generateResetTokenAndSendLink($user->email);

        if ($status !== Password::RESET_LINK_SENT) {
            return $this->showResetLinkError($request, 'We could not send the reset link. Please try again.');
        }

        return back()->with('status', __($status));
    }

    private function validateResetLinkEmail(Request $request): string
    {
        return $request->validate(['email' => ['required', 'email']])['email'];
    }

    private function generateResetTokenAndSendLink(string $email): string
    {
        return Password::sendResetLink(['email' => $email]);
    }

    private function showResetLinkError(Request $request, string $message): RedirectResponse
    {
        return back()->withErrors(['email' => $message])->onlyInput('email');
    }

    public function showResetPassword(string $token): View
    {
        return view('auth.reset-password', ['token' => $token, 'email' => request('email')]);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        // Sequence diagram: validateInput(credentials), getResetToken(email), verifyResetToken(token).
        // The password broker performs the token lookup, expiry check, and one-time-token deletion.
        $data = $this->validateNewPasswordInput($request);

        if (User::getUser($data['email']) === null) {
            return $this->showResetError($request, 'This password reset link is invalid or has expired.');
        }

        $status = Password::reset($data, $this->updatePasswordCallback(...));

        if ($status !== Password::PASSWORD_RESET) {
            return $this->showResetError($request, 'This password reset link is invalid or has expired.');
        }

        return redirect()->route('login')->with('status', __($status));
    }

    /** @return array{token: string, email: string, password: string, password_confirmation: string} */
    private function validateNewPasswordInput(Request $request): array
    {
        return $request->validate([
            'token' => ['required'],
            'email' => ['required', 'email'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
    }

    private function updatePasswordCallback(User $user, string $password): void
    {
        // Sequence diagram: hashPassword(password), then updatePassword(email, hashedPassword).
        $user->forceFill([
            'password' => Hash::make($password),
            'remember_token' => Str::random(60),
        ])->save();
        event(new PasswordReset($user));
    }

    private function showResetError(Request $request, string $message): RedirectResponse
    {
        return back()->withErrors(['email' => $message])->onlyInput('email');
    }

    public function profile(Request $request): View
    {
        $user = $request->user();

        return view('profile', [
            'user' => $user,
            'profilePhotoUrl' => $user->profile_photo_path
                ? Storage::disk('public')->url($user->profile_photo_path)
                : asset('images/default-avatar.svg'),
        ]);
    }

    public function updateProfile(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email,'.$user->id],
        ]);
        try {
            $user->update($data);
        } catch (QueryException $exception) {
            report($exception);

            return back()->withInput()->withErrors(['profile' => 'Your profile could not be updated. Please try again.']);
        }

        return back()->with('status', 'Profile updated.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'confirmed', PasswordRule::defaults()],
        ]);
        $request->user()->update(['password' => $data['password']]);

        return back()->with('status', 'Password updated.');
    }
}
