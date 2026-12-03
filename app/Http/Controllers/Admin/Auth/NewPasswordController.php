<?php

namespace App\Http\Controllers\Admin\Auth;

use App\Http\Controllers\Controller;
use App\Models\Admin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class NewPasswordController extends Controller {
    /**
     * Display the password reset view.
     */
    public function custom_reset_password_page(Request $request, $token) {

        $admin = Admin::select('id', 'name', 'email', 'forget_password_token')->where('forget_password_token', $token)->first();

        if (!$admin) {
            $notification = __('Invalid token, please try again');
            $notification = ['message' => $notification, 'alert-type' => 'error'];

            return redirect()->route('admin.password.request')->with($notification);
        }

        return view('admin.auth.reset-password', ['admin' => $admin, 'token' => $token]);
    }

    /**
     * Handle an incoming new password request.
     */
    public function custom_reset_password_store(Request $request, $token) {

        $rules = [
            'email'    => 'required',
            'password' => 'required|min:4|confirmed',
        ];
        $customMessages = [
            'email.required'    => __('Email is required'),
            'password.required' => __('Password is required'),
            'password.min'      => __('Password must be 4 characters'),
        ];
        $this->validate($request, $rules, $customMessages);

        $admin = Admin::where('forget_password_token', $token)->where('email', $request->email)->first();

        if (!$admin) {
            $notification = __('Invalid token, please try again');
            $notification = ['message' => $notification, 'alert-type' => 'error'];

            return redirect()->back()->with($notification);
        }

        $changes = [
            'password' => Hash::make($request->password),
            'forget_password_token' => null,
            'remember_token' => Str::random(60),
        ];

        if ($admin->must_change_password) {
            $changes['must_change_password'] = false;
            $changes['temporary_password_expires_at'] = null;
        }

        $updated = Admin::whereKey($admin->id)
            ->where('forget_password_token', $token)
            ->update($changes);

        if (!$updated) {
            return redirect()->route('admin.password.request')->with([
                'message' => __('Invalid token, please try again'),
                'alert-type' => 'error',
            ]);
        }

        $notification = __('Password Reset successfully');
        $notification = ['message' => $notification, 'alert-type' => 'success'];

        return redirect()->route('admin.login')->with($notification);

    }
}
