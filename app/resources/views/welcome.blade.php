<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="bg-gradient-to-br from-gray-50 to-gray-100 text-gray-800 min-h-screen flex flex-col">
        <header class="w-full py-6 px-4 sm:px-6 lg:px-8">
            <div class="max-w-7xl mx-auto flex justify-between items-center">
                <div class="flex items-center space-x-2">
                    <div class="w-10 h-10 rounded-lg bg-blue-600 flex items-center justify-center">
                        <span class="text-white font-bold text-xl">A</span>
                    </div>
                    <span class="text-xl font-bold text-gray-900">AttendanceApp</span>
                </div>

                <nav class="flex items-center space-x-4">
                    @auth
                        <a
                            href="{{ route('user.dashboard') }}"
                            class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition shadow-sm hover:shadow-md"
                        >
                            Dashboard
                        </a>
                    @else
                        <a
                            href="{{ route('login') }}"
                            class="px-4 py-2 text-gray-700 hover:text-gray-900 hover:bg-gray-100 rounded-lg transition"
                        >
                            Log in
                        </a>

                        @if (Route::has('register'))
                            <a
                                href="{{ route('register') }}"
                                class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-lg transition shadow-sm hover:shadow-md"
                            >
                                Register
                            </a>
                        @endif
                    @endauth
                </nav>
            </div>
        </header>

        <main class="flex-1">
            <!-- Hero Section -->
            <section class="py-16 md:py-24 px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto text-center">
                    <div class="mb-10">
                        <h1 class="text-4xl md:text-6xl font-extrabold text-gray-900 mb-6 leading-tight">
                            Streamline Your <span class="text-blue-600">Attendance</span> Management
                        </h1>
                        <p class="text-lg md:text-xl text-gray-600 max-w-3xl mx-auto mb-10">
                            Efficiently track and manage attendance for your organization with our secure, easy-to-use platform.
                        </p>
                    </div>

                    <div class="flex flex-col sm:flex-row gap-4 justify-center mb-16">
                        <a href="{{ route('login') }}"
                           class="px-8 py-4 bg-blue-600 hover:bg-blue-700 text-white text-lg font-semibold rounded-xl transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                            Sign In
                        </a>
                        <a href="{{ route('register') }}"
                           class="px-8 py-4 bg-white hover:bg-gray-50 text-blue-600 text-lg font-semibold rounded-xl border border-gray-200 transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                            Create Organization
                        </a>
                    </div>

                    <div class="bg-white rounded-2xl shadow-xl p-8 max-w-4xl mx-auto border border-gray-100">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                            <div class="text-center p-4">
                                <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                    </svg>
                                </div>
                                <h3 class="font-semibold text-gray-900 mb-2">Secure</h3>
                                <p class="text-gray-600 text-sm">Enterprise-grade security to protect your data</p>
                            </div>
                            <div class="text-center p-4">
                                <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path>
                                    </svg>
                                </div>
                                <h3 class="font-semibold text-gray-900 mb-2">Fast</h3>
                                <p class="text-gray-600 text-sm">Quick and easy attendance tracking</p>
                            </div>
                            <div class="text-center p-4">
                                <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center mx-auto mb-3">
                                    <svg class="w-6 h-6 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                    </svg>
                                </div>
                                <h3 class="font-semibold text-gray-900 mb-2">Insightful</h3>
                                <p class="text-gray-600 text-sm">Detailed reports and analytics</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Features Section -->
            <section class="py-16 md:py-24 bg-white px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center mb-16">
                        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Powerful Features</h2>
                        <p class="text-lg text-gray-600 max-w-2xl mx-auto">Everything you need to manage attendance efficiently</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-8">
                        <div class="bg-gray-50 rounded-xl p-8 hover:shadow-lg transition-shadow">
                            <div class="w-14 h-14 rounded-lg bg-blue-100 flex items-center justify-center mb-6">
                                <svg class="w-7 h-7 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Real-time Tracking</h3>
                            <p class="text-gray-600">Monitor attendance in real-time with live dashboards and instant notifications.</p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-8 hover:shadow-lg transition-shadow">
                            <div class="w-14 h-14 rounded-lg bg-green-100 flex items-center justify-center mb-6">
                                <svg class="w-7 h-7 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Secure Access</h3>
                            <p class="text-gray-600">Role-based permissions and secure authentication to protect sensitive data.</p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-8 hover:shadow-lg transition-shadow">
                            <div class="w-14 h-14 rounded-lg bg-purple-100 flex items-center justify-center mb-6">
                                <svg class="w-7 h-7 text-purple-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Detailed Reports</h3>
                            <p class="text-gray-600">Generate comprehensive reports with insights and analytics for better decisions.</p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-8 hover:shadow-lg transition-shadow">
                            <div class="w-14 h-14 rounded-lg bg-yellow-100 flex items-center justify-center mb-6">
                                <svg class="w-7 h-7 text-yellow-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Automated Reminders</h3>
                            <p class="text-gray-600">Set up automated notifications to remind users about attendance requirements.</p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-8 hover:shadow-lg transition-shadow">
                            <div class="w-14 h-14 rounded-lg bg-red-100 flex items-center justify-center mb-6">
                                <svg class="w-7 h-7 text-red-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Team Management</h3>
                            <p class="text-gray-600">Easily manage teams, groups, and permissions with intuitive controls.</p>
                        </div>

                        <div class="bg-gray-50 rounded-xl p-8 hover:shadow-lg transition-shadow">
                            <div class="w-14 h-14 rounded-lg bg-indigo-100 flex items-center justify-center mb-6">
                                <svg class="w-7 h-7 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 7v10c0 2.21 1.79 4 4 4h8c2.21 0 4-1.79 4-4V7M4 7c0-2.21 1.79-4 4-4h8c2.21 0 4 1.79 4 4m0 5c0 2.21-1.79 4-4 4H8c-2.21 0-4-1.79-4-4"></path>
                                </svg>
                            </div>
                            <h3 class="text-xl font-bold text-gray-900 mb-3">Data Export</h3>
                            <p class="text-gray-600">Export attendance data in various formats for integration with other systems.</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Testimonials Section -->
            <section class="py-16 md:py-24 bg-gray-50 px-4 sm:px-6 lg:px-8">
                <div class="max-w-7xl mx-auto">
                    <div class="text-center mb-16">
                        <h2 class="text-3xl md:text-4xl font-bold text-gray-900 mb-4">Trusted by Organizations</h2>
                        <p class="text-lg text-gray-600 max-w-2xl mx-auto">See what our customers say about our attendance management solution</p>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                        <div class="bg-white rounded-xl p-8 shadow-sm">
                            <div class="flex items-center mb-4">
                                <div class="w-12 h-12 rounded-full bg-blue-100 flex items-center justify-center text-blue-800 font-bold mr-4">
                                    JS
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-900">John Smith</h4>
                                    <p class="text-gray-600 text-sm">HR Director, TechCorp</p>
                                </div>
                            </div>
                            <p class="text-gray-600 italic">"AttendanceApp has revolutionized how we track employee attendance. The interface is intuitive and the reports are incredibly detailed."</p>
                        </div>

                        <div class="bg-white rounded-xl p-8 shadow-sm">
                            <div class="flex items-center mb-4">
                                <div class="w-12 h-12 rounded-full bg-green-100 flex items-center justify-center text-green-800 font-bold mr-4">
                                    SJ
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-900">Sarah Johnson</h4>
                                    <p class="text-gray-600 text-sm">Operations Manager, EduLearn</p>
                                </div>
                            </div>
                            <p class="text-gray-600 italic">"The automated notifications have reduced our administrative workload by 50%. Highly recommend for any organization."</p>
                        </div>

                        <div class="bg-white rounded-xl p-8 shadow-sm">
                            <div class="flex items-center mb-4">
                                <div class="w-12 h-12 rounded-full bg-purple-100 flex items-center justify-center text-purple-800 font-bold mr-4">
                                    MC
                                </div>
                                <div>
                                    <h4 class="font-bold text-gray-900">Mike Chen</h4>
                                    <p class="text-gray-600 text-sm">CEO, StartupXYZ</p>
                                </div>
                            </div>
                            <p class="text-gray-600 italic">"Scalable and secure - AttendanceApp grows with us. The detailed analytics help us make better workforce decisions."</p>
                        </div>
                    </div>
                </div>
            </section>

            <!-- CTA Section -->
            <section class="py-16 md:py-24 bg-gradient-to-r from-blue-600 to-indigo-700 text-white">
                <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-center">
                    <h2 class="text-3xl md:text-4xl font-bold mb-6">Ready to Transform Your Attendance Management?</h2>
                    <p class="text-xl text-blue-100 max-w-2xl mx-auto mb-10">Join thousands of organizations already using AttendanceApp for efficient workforce tracking.</p>

                    <div class="flex flex-col sm:flex-row gap-4 justify-center">
                        <a href="{{ route('register') }}"
                           class="px-8 py-4 bg-white text-blue-600 text-lg font-semibold rounded-xl transition-all shadow-lg hover:shadow-xl transform hover:-translate-y-0.5">
                            Start Free Trial
                        </a>
                        <a href="#"
                           class="px-8 py-4 bg-transparent border-2 border-white text-white text-lg font-semibold rounded-xl transition-all hover:bg-white/10">
                            Schedule Demo
                        </a>
                    </div>
                </div>
            </section>
        </main>

        <footer class="bg-white border-t border-gray-200 py-8">
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                <div class="md:flex md:items-center md:justify-between">
                    <div class="flex justify-center md:justify-start">
                        <span class="text-gray-600">&copy; {{ date('Y') }} AttendanceApp. All rights reserved.</span>
                    </div>
                    <div class="mt-4 md:mt-0 flex justify-center space-x-6">
                        <a href="#" class="text-gray-500 hover:text-gray-700">Privacy</a>
                        <a href="#" class="text-gray-500 hover:text-gray-700">Terms</a>
                        <a href="#" class="text-gray-500 hover:text-gray-700">Contact</a>
                    </div>
                </div>
            </div>
        </footer>
    </body>
</html>