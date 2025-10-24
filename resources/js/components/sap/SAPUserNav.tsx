import React from 'react';
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuLabel,
  DropdownMenuSeparator,
  DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { Button } from '@/components/ui/button';
import { User, LogOut, Settings, UserCircle } from 'lucide-react';
import { usePage, router } from '@inertiajs/react';
import type { PageProps } from '@/types';

interface SAPUserNavProps {
  className?: string;
}

const SAPUserNav: React.FC<SAPUserNavProps> = ({ className = '' }) => {
  const { auth } = usePage<PageProps>().props;

  const handleLogout = () => {
    router.post(route('logout'));
  };

  return (
    <DropdownMenu>
      <DropdownMenuTrigger asChild>
        <Button
          variant="ghost"
          className={`relative h-8 w-8 rounded-full flex items-center justify-center ${className}`}
          aria-label="Open user menu"
        >
          {auth.user?.avatar_url ? (
            <img
              src={auth.user.avatar_url}
              alt={auth.user.name}
              className="h-8 w-8 rounded-full object-cover"
            />
          ) : (
            <UserCircle className="h-7 w-7 text-gray-500" />
          )}
        </Button>
      </DropdownMenuTrigger>
      <DropdownMenuContent className="w-56" align="end" forceMount>
        <DropdownMenuLabel>
          <div className="flex flex-col">
            <span className="font-medium">{auth.user?.name}</span>
            <span className="text-xs text-muted-foreground">{auth.user?.email}</span>
          </div>
        </DropdownMenuLabel>
        <DropdownMenuSeparator />
        <DropdownMenuItem
          onClick={() => router.visit(route('profile.edit'))}
          className="flex items-center gap-2 cursor-pointer"
        >
          <User className="h-4 w-4" />
          Profile
        </DropdownMenuItem>
        <DropdownMenuItem
          onClick={() => router.visit(route('settings'))}
          className="flex items-center gap-2 cursor-pointer"
        >
          <Settings className="h-4 w-4" />
          Settings
        </DropdownMenuItem>
        <DropdownMenuSeparator />
        <DropdownMenuItem
          onClick={handleLogout}
          className="flex items-center gap-2 text-red-600 cursor-pointer"
        >
          <LogOut className="h-4 w-4" />
          Log Out
        </DropdownMenuItem>
      </DropdownMenuContent>
    </DropdownMenu>
  );
};

export default SAPUserNav;
