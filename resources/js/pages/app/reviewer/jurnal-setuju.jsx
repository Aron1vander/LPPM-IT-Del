import AppLayout from "@/layouts/app-layout";
import { Head, usePage } from "@inertiajs/react";
import { useMemo, useState } from "react";
import { Button } from "@/components/ui/button";
import { Input } from "@/components/ui/input";
import {
  DropdownMenu,
  DropdownMenuContent,
  DropdownMenuItem,
  DropdownMenuTrigger,
} from "@/components/ui/dropdown-menu";
import {
  Card,
  CardContent,
  CardDescription,
  CardHeader,
  CardTitle,
} from "@/components/ui/card";
import { Avatar, AvatarFallback, AvatarImage } from "@/components/ui/avatar";
import { Separator } from "@/components/ui/separator";
import { Search, ChevronDown, Download } from "lucide-react";
import { route } from "ziggy-js";

export default function JurnalSetuju({ papers = [] }) {
  const { auth } = usePage().props;
  const userName = auth?.name ?? auth?.user?.name ?? "User";

  const [query, setQuery] = useState("");
  const [filter, setFilter] = useState("Semua");

  const filtered = useMemo(() => {
    const q = query.toLowerCase();
    return papers.filter((p) => {
      const matchQ =
        !q ||
        p.title?.toLowerCase().includes(q) ||
        p.applicant?.toLowerCase().includes(q);

      return matchQ && filter === "Semua";
    });
  }, [papers, query, filter]);

  return (
    <AppLayout>
      <Head title="Jurnal Disetujui" />

      <div className="mx-auto w-full max-w-5xl p-6">
        <Card className="mb-6">
          <CardHeader className="pb-3">
            <CardTitle className="text-xl sm:text-2xl">Hay, {userName}</CardTitle>
            <CardDescription>Berikut adalah jurnal disetujui</CardDescription>
          </CardHeader>
        </Card>

        {/* Search + Filter */}
        <div className="mb-2 grid grid-cols-1 gap-3 sm:grid-cols-2">
          <div className="relative">
            <Search className="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-muted-foreground" />
            <Input
              value={query}
              onChange={(e) => setQuery(e.target.value)}
              placeholder="Search"
              className="pl-9"
            />
          </div>

          <div className="flex sm:justify-end">
            <DropdownMenu>
              <DropdownMenuTrigger asChild>
                <Button variant="outline">
                  Filter <ChevronDown className="ml-2 h-4 w-4" />
                </Button>
              </DropdownMenuTrigger>
              <DropdownMenuContent align="end" className="w-48">
                <DropdownMenuItem onClick={() => setFilter("Semua")}>
                  Semua
                </DropdownMenuItem>
              </DropdownMenuContent>
            </DropdownMenu>
          </div>
        </div>

        <Separator className="mb-4" />

        <div className="space-y-3">
          {filtered.map((p) => (
            <Card key={p.id}>
              <CardContent className="p-4">
                <div className="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">

                  {/* Info */}
                  <div className="flex min-w-0 items-center gap-3">
                    <Avatar className="h-10 w-10">
                      <AvatarImage src="" alt={p.title} />
                      <AvatarFallback>▲</AvatarFallback>
                    </Avatar>
                    <div className="min-w-0">
                      <p className="truncate font-medium">{p.title}</p>
                      <p className="text-xs text-muted-foreground mt-1">
                        {p.applicant} • {p.date}
                      </p>
                    </div>
                  </div>

                  {/* Aksi */}
                  <div className="flex gap-2 sm:items-center sm:justify-end">

                    {/* Review button → disabled jika status != disetujui */}
                    <Button
                      variant="secondary"
                      size="sm"
                      disabled={p.status !== "disetujui"}
                      onClick={() => {
                        if (p.status === "disetujui") {
                          window.location.href = route("review.jurnal.show", p.review_id);
                        }
                      }}
                    >
                      Review Jurnal
                    </Button>

                    <Button
                      variant="outline"
                      size="sm"
                      type="button"
                      onClick={() =>
                        (window.location.href = route("review.jurnal.download", p.review_id))
                      }
                    >
                      <Download className="mr-2 h-4 w-4" />
                      Download Jurnal
                    </Button>
                  </div>
                </div>
              </CardContent>
            </Card>
          ))}

          {filtered.length === 0 && (
            <Card>
              <CardContent className="p-6 text-center text-muted-foreground">
                Tidak ada jurnal disetujui.
              </CardContent>
            </Card>
          )}
        </div>
      </div>
    </AppLayout>
  );
}
