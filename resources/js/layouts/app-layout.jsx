import { AppSidebar } from "@/components/app-sidebar";
import { Button } from "@/components/ui/button";

import {
  Select,
  SelectContent,
  SelectGroup,
  SelectItem,
  SelectLabel,
  SelectTrigger,
  SelectValue,
} from "@/components/ui/select";

import { Separator } from "@/components/ui/separator";
import {
  SidebarInset,
  SidebarProvider,
  SidebarTrigger,
} from "@/components/ui/sidebar";

import { useTheme } from "@/providers/theme-provider";
import { usePage } from "@inertiajs/react";
import * as Icon from "@tabler/icons-react";
import { Moon, Sun, HandCoins } from "lucide-react";
import { Toaster } from "sonner";
import { route } from "ziggy-js";

export default function AppLayout({ children }) {
  const { auth, appName, pageName } = usePage().props;
  const { theme, colorTheme, toggleTheme, setColorTheme } = useTheme();

  // ======================================================
  // NORMALISASI ROLE USER
  // ======================================================
  let userAkses = auth?.akses ?? [];

  if (typeof userAkses === "string") {
    userAkses = userAkses.includes(",")
      ? userAkses.split(",").map((v) => v.trim())
      : [userAkses];
  }

  if (Array.isArray(userAkses) && userAkses.length === 1 && userAkses[0].includes(",")) {
    userAkses = userAkses[0].split(",").map((v) => v.trim());
  }

  console.log("ROLE FINAL:", userAkses);

  // ======================================================
  // MENU NAVIGASI
  // ======================================================

  const navData = [
  {
    title: "Main",
    items: [
      { title: "Beranda", url: route("home"), icon: Icon.IconHome },

      // REGISTRASI (Dosen)
      {
        title: "Registrasi",
        collapsible: true,
        icon: HandCoins,
        roles: ["Dosen"],
        items: [
          {
            title: "Seminar",
            url: route("registrasi.seminar"),
            icon: Icon.IconNotebook,
          },
          {
            title: "Jurnal",
            url: route("registrasi.jurnal"),
            icon: Icon.IconFileCertificate,
          },
        ],
      },

      // REVIEWER
      {
        title: "Review",
        collapsible: true,
        icon: Icon.IconMessage2,
        roles: ["Reviewer"],
        items: [
          {
            title: "Jurnal Masuk",
            url: route("review.jurnal.masuk"),
            icon: Icon.IconInbox,
          },
          {
            title: "Jurnal Disetujui",
            url: route("review.jurnal.disetujui"),
            icon: Icon.IconCircleCheck,
          },
          {
            title: "Jurnal Finalisasi",
            url: route("review.jurnal.final"),
            icon: Icon.IconChecklist,
          },
        ],
      },

      // KAPRODI
      {
        title: "Persetujuan Kaprodi",
        collapsible: true,
        roles: ["Kaprodi"],
        icon: Icon.IconChecklist,
        items: [
          {
            title: "Jurnal",
            url: route("persetujuan.kaprodi.jurnal"),
            icon: Icon.IconFileCheck,
          },
        ],
      },

      // LPPM
      {
        title: "Pengajuan Dana",
        collapsible: true,
        roles: ["LPPM"],
        icon: Icon.IconReportMoney,
        items: [
          {
            title: "Jurnal",
            url: route("lppm.pengajuan-dana"),
            icon: Icon.IconListCheck,
          },
        ],
      },

      // KEUANGAN
      {
        title: "Pencairan Dana",
        collapsible: true,
        roles: ["Keuangan"],
        icon: Icon.IconCash,
        items: [
          {
            title: "Jurnal",
            url: route("keuangan.pencairan"),
            icon: Icon.IconCashBanknote,
          },
        ],
      },
    ],
  },

  // ADMIN
  {
    title: "Admin",
    roles: ["Admin"],
    items: [
      {
        title: "Hak Akses",
        url: route("hak-akses"),
        icon: Icon.IconLock,
      },
    ],
  },
];

  // ======================================================
  // FILTER NAVIGATION BASED ON ROLE
  // ======================================================

  const filteredNavData = navData
    .map((group) => {
      // Filter entire group by role
      if (group.roles && !group.roles.some((r) => userAkses.includes(r))) {
        return null;
      }

      // Filter items inside group
      const filteredItems = group.items.filter((item) => {
        if (!item.roles) return true;
        return item.roles.some((r) => userAkses.includes(r));
      });

      if (filteredItems.length === 0) return null;

      return { ...group, items: filteredItems };
    })
    .filter(Boolean);

  return (
    <>
      <SidebarProvider>
        <AppSidebar
          active={pageName}
          user={auth}
          navData={filteredNavData}
          appName={appName}
          variant="inset"
        />

        <SidebarInset>
          {/* ========================================================= */}
          {/*                        HEADER BAR                         */}
          {/* ========================================================= */}
          <header className="flex h-[var(--header-height)] items-center gap-2 border-b sticky top-0 z-50 bg-background/95 backdrop-blur-sm">
            <div className="flex w-full items-center px-4 gap-2">
              <SidebarTrigger />
              <Separator orientation="vertical" className="mx-2 h-4" />

              <h1 className="text-base font-semibold">{pageName}</h1>

              <div className="ml-auto flex items-center gap-2">
                {/* COLOR THEME SELECT */}
                <Select value={colorTheme} onValueChange={setColorTheme}>
                  <SelectTrigger className="h-8">
                    <SelectValue placeholder="Tema" />
                  </SelectTrigger>
                  <SelectContent>
                    <SelectGroup>
                      <SelectLabel>Tema</SelectLabel>
                      {["blue", "green", "default", "orange", "red", "rose", "violet", "yellow"].map(
                        (c) => (
                          <SelectItem key={c} value={c}>
                            {c}
                          </SelectItem>
                        )
                      )}
                    </SelectGroup>
                  </SelectContent>
                </Select>

                {/* LIGHT / DARK MODE */}
                <Button variant="ghost" size="icon" onClick={toggleTheme}>
                  {theme === "light" ? (
                    <Sun className="h-4 w-4" />
                  ) : (
                    <Moon className="h-4 w-4" />
                  )}
                </Button>

              </div>
            </div>
          </header>

          {/* MAIN CONTENT */}
          <div className="flex-1 px-4 py-4 md:px-6 md:py-6">{children}</div>
        </SidebarInset>
      </SidebarProvider>

      <Toaster richColors position="top-center" />
    </>
  );
}
