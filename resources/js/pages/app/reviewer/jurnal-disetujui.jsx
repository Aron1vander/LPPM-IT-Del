import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { route } from "ziggy-js";
import { Button } from "@/components/ui/button";
import { Card } from "@/components/ui/card";
import Swal from "sweetalert2";

export default function JurnalDisetujui({ pageName, papers = [], auth }) {

  const formatStatus = (status) => {
    switch (status) {
      case "disetujui":
        return "Sudah Disetujui";
      case "menunggu_perbaikan":
        return "Menunggu Perbaikan";
      case "menunggu_direview":
        return "Menunggu Review Ulang";
      case "finalisasi":
        return "Sudah Final";
      default:
        return status;
    }
  };

  return (
    <AppLayout>
      <Head title={pageName} />

      <div className="mx-auto w-full max-w-5xl p-6 space-y-6">

        {/* HEADER */}
        <div className="bg-white p-6 rounded-xl shadow">
          <h1 className="text-3xl font-semibold">Hai, {auth?.name}</h1>
          <p className="text-gray-500 text-sm mt-1">
            Berikut adalah jurnal yang sudah Anda setujui
          </p>
        </div>

        {/* LIST JURNAL */}
        <div className="space-y-4">
          {papers?.map((item) => {

            // --- BOLEH REVIEW JIKA ---
            // disetujui atau menunggu_direview
            const canReview = ["disetujui", "menunggu_direview"].includes(item.status);

            // --- BOLEH FINALISASI JIKA ---
            // status disetujui ATAU menunggu_direview
            // DAN sudah ada catatan review
            const canConfirm =
              ["disetujui", "menunggu_direview"].includes(item.status) &&
              item.notes_count > 0;

            return (
              <Card key={item.id} className="p-4 rounded-xl shadow-sm">

                <div className="flex items-start justify-between">
                  {/* INFO */}
                  <div className="flex items-start gap-3">
                    <div className="h-10 w-10 rounded-full bg-black flex items-center justify-center">
                      <svg xmlns="http://www.w3.org/2000/svg"
                        fill="white" viewBox="0 0 24 24"
                        className="h-4 w-4">
                        <path d="M8 5v14l11-7z" />
                      </svg>
                    </div>

                    <div>
                      <p className="font-medium text-[15px]">
                        {item.title}
                      </p>
                      <p className="text-xs text-gray-500 mt-1">
                        {item.applicant}
                      </p>
                    </div>
                  </div>

                  {/* STATUS */}
                  <p className="text-xs text-gray-500">
                    Status : {formatStatus(item.status)}
                  </p>
                </div>

                {/* ACTION */}
                <div className="flex items-center justify-between mt-3">

                  {/* Download */}
                  <Button
                    variant="outline"
                    onClick={() =>
                      window.location.href = route("review.jurnal.download", item.review_id)
                    }
                  >
                    Download Jurnal
                  </Button>

                  <div className="flex gap-2">

                    {/* Review Jurnal */}
                    <Button
                      variant="secondary"
                      size="sm"
                      disabled={!canReview}
                      onClick={() => {
                        if (!canReview) return;
                        window.location.href = route("review.jurnal.show", item.review_id);
                      }}
                    >
                      Review Jurnal
                    </Button>

                    {/* Konfirmasi Final */}
                    <Button
                      className="bg-green-600 text-white"
                      size="sm"
                      disabled={!canConfirm}
                      onClick={() => {
                        Swal.fire({
                          title: "Finalisasi Review?",
                          text: "Setelah finalisasi, Anda tidak dapat melakukan review ulang.",
                          icon: "warning",
                          showCancelButton: true,
                          confirmButtonText: "Ya, Finalisasi",
                          cancelButtonText: "Batal",
                          confirmButtonColor: "#16A34A"
                        }).then((result) => {
                          if (result.isConfirmed) {
                            router.post(
                              route("review.jurnal.confirm", item.review_id), // ⬅️ PERBAIKAN DI SINI
                              {},
                              {
                                onSuccess: () => {
                                  Swal.fire({
                                    title: "Berhasil!",
                                    text: "Jurnal telah difinalisasi.",
                                    icon: "success",
                                    confirmButtonText: "OK",
                                  }).then(() => {
                                    window.location.href = route("review.jurnal.final");
                                  });
                                },
                              }
                            );
                          }
                        });
                      }}
                    >
                      Konfirmasi
                    </Button>
                  </div>
                </div>
              </Card>
            );
          })}

          {papers.length === 0 && (
            <div className="text-center text-gray-500 mt-10">
              Tidak ada jurnal disetujui.
            </div>
          )}
        </div>
      </div>
    </AppLayout>
  );
}
