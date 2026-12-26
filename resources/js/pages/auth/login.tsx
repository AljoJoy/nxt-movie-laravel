import { Form, Head, Link } from '@inertiajs/react';
import { store as login } from '@/actions/App/Http/Controllers/Auth/AuthenticatedSessionController';
import { create as register } from '@/actions/App/Http/Controllers/Auth/RegisteredUserController';

export default function Login() {
    return (
        <main className="flex min-h-screen items-center justify-center bg-[#101114] px-6 py-12 text-white">
            <Head title="Log in" />
            <div className="w-full max-w-md">
                <Link href="/" className="text-xl font-bold tracking-tight">
                    <span className="text-rose-400">next</span>frame
                </Link>
                <div className="mt-10 rounded-3xl border border-white/10 bg-white/[0.04] p-8 shadow-2xl">
                    <p className="text-sm font-semibold tracking-[0.2em] text-rose-300 uppercase">
                        Welcome back
                    </p>
                    <h1 className="mt-3 text-3xl font-bold">
                        Pick up where you left off.
                    </h1>

                    <Form
                        action={login.url()}
                        method="post"
                        className="mt-8 space-y-5"
                    >
                        {({ errors, processing }) => (
                            <>
                                <label className="block space-y-2 text-sm font-medium">
                                    <span>Email</span>
                                    <input
                                        name="email"
                                        type="email"
                                        autoComplete="email"
                                        required
                                        className="w-full rounded-xl border border-white/10 bg-black/30 px-4 py-3 text-white transition outline-none placeholder:text-white/35 focus:border-rose-300"
                                        placeholder="you@example.com"
                                    />
                                    {errors.email && (
                                        <span className="block text-rose-300">
                                            {errors.email}
                                        </span>
                                    )}
                                </label>

                                <label className="block space-y-2 text-sm font-medium">
                                    <span>Password</span>
                                    <input
                                        name="password"
                                        type="password"
                                        autoComplete="current-password"
                                        required
                                        className="w-full rounded-xl border border-white/10 bg-black/30 px-4 py-3 text-white transition outline-none focus:border-rose-300"
                                    />
                                    {errors.password && (
                                        <span className="block text-rose-300">
                                            {errors.password}
                                        </span>
                                    )}
                                </label>

                                <label className="flex items-center gap-2 text-sm text-white/65">
                                    <input
                                        name="remember"
                                        type="checkbox"
                                        value="1"
                                        className="accent-rose-400"
                                    />
                                    Keep me signed in
                                </label>

                                <button
                                    type="submit"
                                    disabled={processing}
                                    className="w-full rounded-xl bg-rose-400 px-5 py-3 font-semibold text-black transition hover:bg-rose-300 disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {processing ? 'Logging in…' : 'Log in'}
                                </button>
                            </>
                        )}
                    </Form>

                    <p className="mt-6 text-center text-sm text-white/55">
                        New here?{' '}
                        <Link
                            href={register.url()}
                            className="font-semibold text-rose-300 hover:text-rose-200"
                        >
                            Create an account
                        </Link>
                    </p>
                </div>
                <p className="mt-6 text-center text-xs text-white/35">
                    This product uses the TMDB API but is not endorsed or
                    certified by TMDB.
                </p>
            </div>
        </main>
    );
}
