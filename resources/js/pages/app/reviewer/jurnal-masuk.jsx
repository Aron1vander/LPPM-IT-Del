import AppLayout from "@/layouts/app-layout";
import { Head, router, usePage } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import {
  Dialog,
  DialogContent,
  DialogHeader,
  DialogTitle,
  DialogFooter
} from "@/components/ui/dialog";
import { Textarea } from "@/components/ui/textarea";
import { route } from "ziggy-js";
import { useState } from "react";

export default function JurnalMasuk() {
  const { pageName, reviews, auth } = usePage().props;

  // states
  const [openApprove, setOpenApprove] = useState(false);
  const [openReject, setOpenReject] = useState(false);
  const [selectedId, setSelectedId] = useState(null);
  const [komentar, setKomentar] = useState("");

  const approve = () => {
    router.post(route("review.jurnal.approve", selectedId), {}, {
      onSuccess: () => {
        setOpenApprove(false);
      }
    });
  };

  const reject = () => {
    router.post(route("review.jurnal.reject", selectedId), { komentar }, {
      onSuccess: () => {
        setKomentar("");
        setOpenReject(false);
      }
    });
  };

  const formatStatus = (status) => {
    if (!status) return "-";

    switch (status) {
      case "menunggu":
        return "Menunggu Disetujui";
      case "disetujui":
        return "Sudah Disetujui";
      case "ditolak":
        return "Ditolak Reviewer";
      default:
        return status;
    }
  };

  return (
    <AppLayout>
      <Head title={pageName} />

      {/* HEADER */}
      <div className="mx-auto w-full max-w-5xl p-6 space-y-6">
        <div className="bg-white p-6 rounded-xl shadow-sm">
          <h1 className="text-3xl font-semibold">Hay, {auth?.name}</h1>
          <p className="text-gray-500 text-sm mt-1">
            Berikut adalah jurnal yang masuk
          </p>
        </div>

        {/* SEARCH + FILTER */}
        <div className="flex items-center gap-4">
          <input
            type="text"
            placeholder="Search"
            className="border rounded-lg px-4 py-2 w-64 text-sm"
          />

          <select className="border rounded-lg px-4 py-2 text-sm">
            <option>Filter</option>
          </select>
        </div>

        {/* LIST JURNAL */}
        <div className="space-y-4">
          {reviews?.map((item) => {
            const isReviewed = item.status !== "menunggu";

            return (
              <Card
                key={item.id}
                className="p-4 flex flex-col gap-3 border rounded-xl shadow-sm"
              >
                <div className="flex items-start justify-between">

                  {/* Left Side Info */}
                  <div className="flex items-start gap-3">
                    <div className="h-10 w-10 rounded-full bg-black flex items-center justify-center shadow-sm">
                      <svg
                        xmlns="http://www.w3.org/2000/svg"
                        fill="white"
                        viewBox="0 0 24 24"
                        className="h-4 w-4"
                      >
                        <path d="M8 5v14l11-7z" />
                      </svg>
                    </div>

                    <div>
                      <p className="font-medium text-[15px]">
                        {item.journal?.judul_makalah}
                      </p>
                      <p className="text-xs text-gray-500 mt-1">
                        {item.journal?.user?.name}
                      </p>
                    </div>
                  </div>

                  {/* Status */}
                  <p className="text-xs text-gray-500">
                    Status : {formatStatus(item.status)}
                  </p>
                </div>

                <div className="flex items-center justify-between mt-2">

                  {/* Download button */}
                  <Button
                    variant="outline"
                    onClick={() =>
                      window.location.href = route("review.jurnal.download", item.id)
                    }
                  >
                    Download Jurnal
                  </Button>

                  {/* Action buttons */}
                  <div className="flex gap-2">
                    <Button
                      className="bg-green-600 text-white"
                      disabled={isReviewed}
                      onClick={() => {
                        if (!isReviewed) {
                          setSelectedId(item.id);
                          setOpenApprove(true);
                        }
                      }}
                    >
                      Setuju
                    </Button>

                    <Button
                      variant="destructive"
                      disabled={isReviewed}
                      onClick={() => {
                        if (!isReviewed) {
                          setSelectedId(item.id);
                          setOpenReject(true);
                        }
                      }}
                    >
                      Tolak
                    </Button>
                  </div>

                </div>
              </Card>
            );
          })}
        </div>
      </div>

      {/* MODAL SETUJU */}
      <Dialog open={openApprove} onOpenChange={setOpenApprove}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Setujui Jurnal?</DialogTitle>
          </DialogHeader>

          <p className="text-sm text-muted-foreground">
            Apakah Anda yakin ingin menyetujui jurnal ini?
          </p>

          <DialogFooter>
            <Button variant="outline" onClick={() => setOpenApprove(false)}>
              Batal
            </Button>
            <Button className="bg-green-600" onClick={approve}>
              Setujui
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>

      {/* MODAL TOLAK */}
      <Dialog open={openReject} onOpenChange={setOpenReject}>
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Tolak Jurnal</DialogTitle>
          </DialogHeader>

          <p className="text-sm mb-2">Tuliskan alasan penolakan (opsional)</p>

          <Textarea
            value={komentar}
            onChange={(e) => setKomentar(e.target.value)}
            placeholder="Komentar penolakan..."
          />

          <DialogFooter>
            <Button variant="outline" onClick={() => setOpenReject(false)}>
              Batal
            </Button>
            <Button variant="destructive" onClick={reject}>
              Tolak
            </Button>
          </DialogFooter>
        </DialogContent>
      </Dialog>
    </AppLayout>
  );
}
