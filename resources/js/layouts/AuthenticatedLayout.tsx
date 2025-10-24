import { PageProps } from '@/types';
import { Head, usePage } from '@inertiajs/react';
import { useState } from 'react';
import { Sidebar } from '@/components/navigation/sidebar';
import UserNav from '@/components/user-nav';
import { ThemeToggle } from '@/components/theme-toggle';
import { BellIcon } from 'lucide-react';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Button } from '@/components/ui/button';


interface AuthenticatedLayoutProps {
    header?: React.ReactNode;
    children: React.ReactNode;
}

export default function AuthenticatedLayout({ header, children }: AuthenticatedLayoutProps) {
    const { auth } = usePage<PageProps>().props;
    console.log('AuthenticatedLayout - Auth Object:', auth);

    const [showingNavigationDropdown, setShowingNavigationDropdown] = useState(false);

    return (
        <div className="min-h-screen bg-gray-100 dark:bg-gray-900">
            <Sidebar className="hidden md:flex" />
            <div className="md:ml-64 flex flex-col">
                <nav className="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
                    <div className="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
                        <div className="flex justify-between h-16">
                            <div className="flex">
                                {/* <!-- Logo --> */}
                                <div className="shrink-0 flex items-center">
                                    {/* <ApplicationLogo className="block h-9 w-auto fill-current text-gray-800 dark:text-gray-200" /> */}
                                </div>
                            </div>

                            <div className="hidden sm:flex sm:items-center sm:ms-6">
                                <div className="ms-3 relative flex items-center space-x-4">
                                    <ThemeToggle />
                                    <DropdownMenu>
                                        <DropdownMenuTrigger asChild>
                                            <Button variant="ghost" className="relative h-8 w-8 rounded-full">
                                                <BellIcon className="h-5 w-5" />
                                                <span className="absolute -top-1 -right-1 flex h-4 w-4 items-center justify-center rounded-full bg-red-500 text-xs text-white">
                                                    3
                                                </span>
                                            </Button>
                                        </DropdownMenuTrigger>
                                        <DropdownMenuContent className="w-80" align="end" forceMount>
                                            <DropdownMenuLabel>Notifications</DropdownMenuLabel>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem>
                                                <div className="flex flex-col">
                                                    <span className="font-medium">New vehicle service due</span>
                                                    <span className="text-xs text-muted-foreground">Vehicle ABC-123 needs service by 2024-12-01</span>
                                                </div>
                                            </DropdownMenuItem>
                                            <DropdownMenuItem>
                                                <div className="flex flex-col">
                                                    <span className="font-medium">Driver license expiring</span>
                                                    <span className="text-xs text-muted-foreground">Driver John Doe's license expires in 30 days</span>
                                                </div>
                                            </DropdownMenuItem>
                                            <DropdownMenuItem>
                                                <div className="flex flex-col">
                                                    <span className="font-medium">Urgent: Incident Reported</span>
                                                    <span className="text-xs text-muted-foreground">Incident on Route 42, near Main Street</span>
                                                </div>
                                            </DropdownMenuItem>
                                            <DropdownMenuSeparator />
                                            <DropdownMenuItem>View all notifications</DropdownMenuItem>
                                        </DropdownMenuContent>
                                    </DropdownMenu>
                                    <UserNav />
                                </div>
                            </div>

                            {/* <!-- Hamburger --> */}
                            <div className="-me-2 flex items-center sm:hidden">
                                <button
                                    onClick={() => setShowingNavigationDropdown((previousState) => !previousState)}
                                    className="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 hover:text-gray-500 dark:hover:text-gray-400 hover:bg-gray-100 dark:hover:bg-gray-900 focus:outline-none focus:bg-gray-100 dark:focus:bg-gray-900 focus:text-gray-500 dark:focus:text-gray-400 transition duration-150 ease-in-out"
                                >
                                    <svg className="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                                        <path
                                            className={!showingNavigationDropdown ? 'inline-flex' : 'hidden'}
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            strokeWidth="2"
                                            d="M4 6h16M4 12h16M4 18h16"
                                        />
                                        <path
                                            className={showingNavigationDropdown ? 'inline-flex' : 'hidden'}
                                            strokeLinecap="round"
                                            strokeLinejoin="round"
                                            strokeWidth="2"
                                            d="M6 18L18 6M6 6l12 12"
                                        />
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>

                    {/* <!-- Responsive Navigation Menu --> */}
                    <div className={(showingNavigationDropdown ? 'block' : 'hidden') + ' sm:hidden'}>
                        <div className="pt-2 pb-3 space-y-1">
                            {/* <ResponsiveNavLink href={route('dashboard')} active={route().current('dashboard')}>
                                Dashboard
                            </ResponsiveNavLink> */}
                        </div>

                        {/* <!-- Responsive Settings Options --> */}
                        <div className="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
                            <div className="px-4">
                                <div className="font-medium text-base text-gray-800 dark:text-gray-200">
                                    {auth.user?.name}
                                </div>
                                <div className="font-medium text-sm text-gray-500">{auth.user?.email}</div>
                            </div>

                            <div className="mt-3 space-y-1">
                                {/* <ResponsiveNavLink href={route('profile.edit')}>Profile</ResponsiveNavLink>
                                <ResponsiveNavLink href={route('logout')} method="post" as="button">
                                    Log Out
                                </ResponsiveNavLink> */}
                            </div>
                        </div>
                    </div>
                </nav>

                {header && (
                    <header className="bg-white dark:bg-gray-800 shadow">
                        <div className="max-w-7xl mx-auto py-6 px-4 sm:px-6 lg:px-8">{header}</div>
                    </header>
                )}

                <main className="flex-grow">{children}</main>

            </div>
        </div>
    );
}
