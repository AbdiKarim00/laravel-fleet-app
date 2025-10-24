import { PropsWithChildren, useState } from 'react'
import { Head } from '@inertiajs/react'
import { Sidebar } from '@/components/navigation/sidebar'
import { TopNav } from '@/components/navigation/top-nav'
import { MobileNav } from '@/components/navigation/mobile-nav'
import SessionTimeoutWarning from '@/components/SessionTimeoutWarning'
import { FlashMessages } from '@/components/FlashMessages'
import { 
  Breadcrumb,
  BreadcrumbList,
  BreadcrumbItem,
  BreadcrumbLink,
  BreadcrumbSeparator,
  BreadcrumbPage,
} from '@/components/ui/breadcrumb'
import { Link } from '@inertiajs/react'

interface BreadcrumbItem {
  label: string
  href?: string
}

interface DashboardLayoutProps {
  title?: string
  subtitle?: string
  breadcrumbs?: BreadcrumbItem[]
  actions?: React.ReactNode
}

export default function DashboardLayout({
  title = 'Dashboard',
  subtitle,
  breadcrumbs = [],
  actions,
  children,
}: PropsWithChildren<DashboardLayoutProps>) {
  const [mobileNavOpen, setMobileNavOpen] = useState(false)

  return (
    <>
      <Head title={title} />
      <SessionTimeoutWarning />
      <div className="min-h-screen bg-background">
        {/* Desktop Sidebar */}
        <div className="hidden md:fixed md:inset-y-0 md:left-0 md:z-50 md:block">
          <Sidebar />
        </div>

        {/* Mobile Navigation */}
        <MobileNav open={mobileNavOpen} onOpenChange={setMobileNavOpen} />

        {/* Main content */}
        <div className="md:pl-64">
          {/* Top Navigation */}
          <TopNav
            title={title}
            subtitle={subtitle}
            onMenuClick={() => setMobileNavOpen(true)}
            showMobileMenu
          />

          {/* Breadcrumbs and Actions */}
          {(breadcrumbs.length > 0 || actions) && (
            <div className="flex items-center justify-between border-b bg-card px-6 py-3">
              {breadcrumbs.length > 0 && (
                <Breadcrumb>
                  <BreadcrumbList>
                    <BreadcrumbItem>
                      <BreadcrumbLink asChild>
                        <Link href="/dashboard">Dashboard</Link>
                      </BreadcrumbLink>
                    </BreadcrumbItem>
                    {breadcrumbs.map((item, index) => (
                      <div key={index} className="flex items-center">
                        <BreadcrumbSeparator />
                        <BreadcrumbItem>
                          {item.href ? (
                            <BreadcrumbLink asChild>
                              <Link href={item.href}>{item.label}</Link>
                            </BreadcrumbLink>
                          ) : (
                            <BreadcrumbPage>{item.label}</BreadcrumbPage>
                          )}
                        </BreadcrumbItem>
                      </div>
                    ))}
                  </BreadcrumbList>
                </Breadcrumb>
              )}
              {actions && <div className="flex items-center gap-2">{actions}</div>}
            </div>
          )}

          {/* Page content */}
          <main className="flex-1 p-6">
            {children}
          </main>
        </div>
      </div>
      <FlashMessages />
    </>
  )
}