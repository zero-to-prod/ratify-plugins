<?php

namespace Acme\Fixture\Http\Controllers\Fixtures {

    use Acme\Fixture\Enums\SessionKey;
    use Acme\Fixture\Models\User;
    use Illuminate\Contracts\Auth\StatefulGuard;
    use Illuminate\Contracts\Session\Session as SessionContract;
    use Illuminate\Http\Request;
    use Illuminate\Session\SessionManager;
    use Illuminate\Routing\Redirector;
    use Illuminate\Session\Store;
    use Illuminate\Support\Facades\Auth;
    use Illuminate\Support\Facades\Redirect;
    use Illuminate\Support\Facades\Session;
    use Inertia\Inertia;

    class SessionController
    {
        public function uses(Request $Request, Store $Store, SessionContract $SessionContract, SessionManager $SessionManager): void
        {
            Session::get(SessionKey::pendingOrder->value); // report
            \Session::flush(); // report
            $Request->getSession(); // report
            array_map(session(...), []); // report
            session(); // report
            session(SessionKey::pendingOrder->value); // report
            session()->invalidate(); // report
            $Request->session(); // report
            $Request->session()->regenerateToken(); // report
            request()->session()->flush(); // report
            $Store->flush(); // report
            $SessionContract->flush(); // report
            $SessionManager->driver(); // report
            array_map($Store->forget(...), []); // report
            Auth::forgetUser();
            $Request->path();
        }

        public function writes(Request $Request, Redirector $Redirector, StatefulGuard $StatefulGuard): void
        {
            back()->with('status', 'saved'); // report
            back()->withErrors(['a' => 'b']); // report
            redirect('/')->withInput(); // report
            redirect('/')->onlyInput('a'); // report
            redirect('/')->exceptInput('a'); // report
            redirect()->away('/')->withStatus('saved'); // report
            $Request->flash(); // report
            $Request->flashOnly(['a']); // report
            $Request->flashExcept(['a']); // report
            $Request->flush(); // report
            redirect()->guest('/'); // report
            redirect()->intended('/'); // report
            $Redirector->setIntendedUrl('/'); // report
            Redirect::guest('/'); // report
            Inertia::flash('a', 'b'); // report
            Inertia::clearHistory(); // report
            inertia()->preserveFragment(); // report
            Inertia::render('Welcome')->flash('a', 'b'); // report
            Auth::login(new User); // report
            Auth::logout(); // report
            auth()->attempt([]); // report
            $StatefulGuard->loginUsingId(1); // report
            array_map($Request->flash(...), []); // report
            back()->withCookie('a')->withFragment('b')->withHeaders([]);
            Inertia::render('Welcome')->with('a', 'b');
            collect([])->flash();
        }
    }
}

namespace Acme\Fixture\Storage\Session\Write\Fixtures {

    use Illuminate\Support\Facades\Session;

    class FlushSessionQuery
    {
        public function __invoke(): void
        {
            Session::flush();
        }
    }
}
