import AppLayout from "@/layouts/app-layout";
import { Head, usePage, router } from "@inertiajs/react"; // ⬅️ tambahkan router
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
  DropdownMenu, DropdownMenuContent, DropdownMenuItem, DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import {
  Card, CardContent, CardHeader, CardTitle, CardDescription,
} from "@/components/ui/card";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Separator } from "@/components/ui/separator";
import { Badge } from "@/components/ui/badge";
import { Search, ChevronDown, Download, Check, X as XIcon } from "lucide-react";
import { useMemo, useState } from "react";
import { route } from "ziggy-js"; // ⬅️ untuk nama route

export default function PengajuanTerakhir({ papers = [] }) {
  const { auth } = usePage().props;
  const userName = auth?.name ?? auth?.user?.name ?? "User";

  const [query, setQuery] = useState("");
  const [statusFilter, setStatusFilter] = useState("Semua");

  const samplePapers = [
    { id: 1, title: "Judul Paper 1", applicant: "Dosen Pengaju", date: "dd / mm / yy", status: "menunggu reviewer" },
    { id: 2, title: "Judul Paper 2", applicant: "Dosen Pengaju", date: "dd / mm / yy", status: "menunggu reviewer" },
  ];
  const rows = papers?.length ? papers : samplePapers;

  const filtered = useMemo(() => {
    return rows.filter((p) => {
      const matchQ = !query
        || p.title?.toLowerCase().includes(query.toLowerCase())
        || p.applicant?.toLowerCase().includes(query.toLowerCase());
      const matchS = statusFilter === "Semua"
        || (p.status || "").toLowerCase() === statusFilter.toLowerCase();
      return matchQ && matchS;
    });
  }, [rows, query, statusFilter]);

  const goToDisetujui = () => router.visit(route("review.jurnal.disetujui"));

  return (
    <AppLayout>
      <Head title="Jurnal Masuk" />

      <div className="mx-auto w-full max-w-5xl p-6">
        {/* Greeting */}
        <Card className="mb-6">
          <CardHeader className="pb-3">
            <CardTitle className="text-xl sm:text-2xl">
              Hay, {userName}
            </CardTitle>
            <CardDescription>Berikut adalah jurnal yang masuk</CardDescription>
          </CardHeader>
        </Card>

        {/* Toolbar */}
        <div className="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
          <div className="relative w-full sm:max-w-xs">
            <Search className="pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 h-4 w-4 text-muted-foreground" />
            <Input
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Search"
              className="pl-9"
              aria-label="Cari jurnal"
            />
          </div>

          <DropdownMenu>
            <DropdownMenuTrigger asChild>
              <Button variant="outline" className="inline-flex items-center">
                Filter <ChevronDown className="ml-2 h-4 w-4" />
              </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align="end" className="w-48">
              {["Semua", "menunggu reviewer", "disetujui", "ditolak"].map((s) => (
                <DropdownMenuItem key={s} onClick={() => setStatusFilter(s)} className="capitalize">
                  {s}
                </DropdownMenuItem>
              ))}
            </DropdownMenuContent>
          </DropdownMenu>
        </div>

        <Separator className="mb-4" />

        {/* List */}
        <div className="space-y-3">
          {filtered.map((p) => (
            <Card key={p.id}>
              <CardContent className="p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                  <div className="flex min-w-0 items-center gap-3">
                    <Avatar className="h-10 w-10">
                      <AvatarImage src="" alt={p.title} />
                      <AvatarFallback>▲</AvatarFallback>
                    </Avatar>
                    <div className="min-w-0">
                      <div className="flex items-center gap-2">
                        <p className="truncate font-medium">{p.title}</p>
                        <span className="hidden text-sm text-muted-foreground sm:inline">• {p.applicant}</span>
                      </div>
                      <div className="mt-0.5 flex items-center gap-2 text-xs text-muted-foreground">
                        <span className="sm:hidden">{p.applicant}</span>
                        <span className="sm:ml-0">{p.date}</span>
                      </div>
                    </div>
                  </div>

                  <div className="flex flex-col items-start gap-3 sm:items-end">
                    <div className="text-xs text-muted-foreground">
                      <span className="mr-1">Status :</span>
                      <Badge variant="secondary" className="capitalize">{p.status}</Badge>
                    </div>
                    <div className="flex flex-wrap gap-2">
                      <Button variant="outline" size="sm">
                        <Download className="mr-2 h-4 w-4" /> Download Jurnal
                      </Button>

                      {/* ⬇️ tombol Setuju navigasi ke halaman Jurnal Disetujui */}
                      <Button size="sm" onClick={goToDisetujui}>
                        <Check className="mr-2 h-4 w-4" /> Setuju
                      </Button>

                      <Button variant="destructive" size="sm">
                        <XIcon className="mr-2 h-4 w-4" /> Tolak
                      </Button>
                    </div>
                  </div>
                </div>
              </CardContent>
            </Card>
          ))}
        </div>
      </div>
    </AppLayout>
  );
}

// Alternatif gaya Inertia:
// PengajuanTerakhir.layout = (page) => <AppLayout children={page} />
