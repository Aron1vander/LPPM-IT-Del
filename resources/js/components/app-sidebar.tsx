/* ============================================================
   ==========  ORIGINAL IMPORT (TIDAK DIUBAH)  =================
=============================================================== */

import * as React from "react";
import { useState } from "react";

import { NavUser } from "@/components/nav-user";
import {
    Sidebar,
    SidebarContent,
    SidebarFooter,
    SidebarGroup,
    SidebarGroupLabel,
    SidebarHeader,
    SidebarMenu,
    SidebarMenuButton,
    SidebarMenuItem,
} from "@/components/ui/sidebar";

import { ChevronDown, ChevronRight } from "lucide-react";
import { cn } from "@/lib/utils";

/* ============================================================
   ==========  ORIGINAL INTERFACE (TIDAK DIUBAH)  ==============
=============================================================== */

interface AppSidebarProps extends React.ComponentProps<typeof Sidebar> {
    user: {
        name: string;
        username: string;
        photo: string;
    };
    appName: string;
    navData: {
        title: string;
        groupIcon?: React.ElementType;
        collapsible?: boolean;
        items: {
            title: string;
            url?: string;
            icon?: React.ElementType;
            items?: {
                title: string;
                url?: string;
                icon?: React.ElementType;
            }[];
        }[];
    }[];
}

/* ============================================================
   =============  COMPONENT UTAMA (FINAL)  ======================
=============================================================== */

export function AppSidebar({
    user,
    appName,
    navData,
    ...props
}: AppSidebarProps) {
    const [open, setOpen] = useState<string | null>(null);

    // URL saat ini
    const currentUrl =
        typeof window !== "undefined" ? window.location.pathname : "";

    const toggle = (title: string) => {
        setOpen(prev => (prev === title ? null : title));
    };

    return (
        <Sidebar collapsible="offcanvas" {...props}>
            {/* HEADER */}
            <SidebarHeader>
                <SidebarMenu>
                    <SidebarMenuItem>
                        <SidebarMenuButton asChild>
                            <a href="#">
                                <img
                                    src="/img/logo/sdi-logo-dark.png"
                                    className="w-6 block dark:hidden"
                                />
                                <img
                                    src="/img/logo/sdi-logo-light.png"
                                    className="w-6 hidden dark:block"
                                />
                                <span>{appName}</span>
                            </a>
                        </SidebarMenuButton>
                    </SidebarMenuItem>
                </SidebarMenu>
            </SidebarHeader>

            <SidebarContent>
                <SidebarGroup className="group-data-[collapsible=icon]:hidden">

                    <div className="mb-1">
                        {navData.map((navGroup) => (
                            <div className="mb-2" key={navGroup.title}>
                                <SidebarGroupLabel>{navGroup.title}</SidebarGroupLabel>

                                <SidebarMenu>
                                    {navGroup.items.map((item) => {
                                        const hasChildren = item.items && item.items.length > 0;
                                        const isOpen = open === item.title;
                                        const IconComp = item.icon;

                                        // Parent active: cek URL
                                        const parentActive = item.url
                                            ? currentUrl.startsWith(item.url)
                                            : false;

                                        return (
                                            <div key={item.title}>

                                                {/* PARENT */}
                                                <SidebarMenuItem>
                                                    <SidebarMenuButton
                                                        asChild
                                                        className={cn(
                                                            "hover:bg-primary/5 hover:text-primary flex items-center justify-between",
                                                            parentActive &&
                                                                "bg-primary/5 text-primary border-l border-primary"
                                                        )}
                                                    >
                                                        <a
                                                            href={item.url ?? "#"}
                                                            onClick={(e) => {
                                                                if (hasChildren) {
                                                                    e.preventDefault();
                                                                    toggle(item.title);
                                                                }
                                                            }}
                                                            className="flex w-full items-center justify-between"
                                                        >
                                                            <div className="flex items-center gap-2">
                                                                {IconComp && (
                                                                    <IconComp className="h-4 w-4" />
                                                                )}
                                                                <span>{item.title}</span>
                                                            </div>

                                                            {hasChildren &&
                                                                (isOpen ? (
                                                                    <ChevronDown className="h-4 w-4" />
                                                                ) : (
                                                                    <ChevronRight className="h-4 w-4" />
                                                                ))}
                                                        </a>
                                                    </SidebarMenuButton>
                                                </SidebarMenuItem>

                                                {/* CHILDREN */}
                                                {hasChildren && isOpen && (
                                                    <div className="ml-4 pl-3 border-l mt-1 space-y-1">
                                                        {item.items!.map((child) => {
                                                            const ChildIcon = child.icon;

                                                            // Child active
                                                            const childActive = child.url
                                                                ? currentUrl.startsWith(child.url)
                                                                : false;

                                                            return (
                                                                <SidebarMenuItem key={child.title}>
                                                                    <SidebarMenuButton
                                                                        asChild
                                                                        className={cn(
                                                                            "rounded px-2 py-1.5 flex items-center gap-2 text-sm",
                                                                            childActive
                                                                                ? "bg-muted"
                                                                                : "hover:bg-muted"
                                                                        )}
                                                                    >
                                                                        <a href={child.url ?? "#"}>
                                                                            {ChildIcon && (
                                                                                <ChildIcon className="h-4 w-4" />
                                                                            )}
                                                                            <span>{child.title}</span>
                                                                        </a>
                                                                    </SidebarMenuButton>
                                                                </SidebarMenuItem>
                                                            );
                                                        })}
                                                    </div>
                                                )}

                                            </div>
                                        );
                                    })}
                                </SidebarMenu>

                            </div>
                        ))}
                    </div>

                </SidebarGroup>
            </SidebarContent>

            {/* FOOTER */}
            <SidebarFooter>
                <NavUser user={user} />
            </SidebarFooter>
        </Sidebar>
    );
}

export default AppSidebar;