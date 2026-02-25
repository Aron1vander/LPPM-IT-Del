import AppLayout from "@/layouts/app-layout";
import { Loader2 } from "lucide-react";
import { route } from "ziggy-js";
import { Button } from "@/components/ui/button";

export default function RegisterPageEmpat({ journal, hasil = [] }) {

  const steps = [
    "Submit Data",
    "Submit Paper",
    "Review",
    "Submit Artefak",
    "Konfirmasi Kaprodi",
    "Konfirmasi LPPM",
    "Pencairan Dana",
    "Berhasil",
  ];

  const activeStep = 1;
  const isReviewed = hasil.length > 0;

  // --- GROUPING REVIEW PER REVIEWER ---
  const groupedReview = Object.values(
    hasil.reduce((acc, item) => {
      if (!acc[item.review_id]) {
        acc[item.review_id] = {
          review_id: item.review_id,
          reviewer: item.reviewer,
          status: item.review?.status ?? "menunggu_perbaikan",
        };
      }
      return acc;
    }, {})
  );

  const formatStatus = (status) => {
    switch (status) {
      case "menunggu_perbaikan":
        return "Menunggu Perbaikan";
      case "menunggu_direview":
        return "Menunggu Reviewer";
      case "disetujui":
        return "Sudah Disetujui";
      case "menunggu_disetujui":
        return "Menunggu Disetujui";
      default:
        return status;
    }
  };

  return (
    <AppLayout>
      <div className="max-w-5xl mx-auto px-6 py-10 space-y-10">

        {/* ================= STEP BAR ================= */}
        <div className="flex justify-between items-center px-6">
          {steps.map((label, index) => {
            const active = index <= activeStep;

            return (
              <div
                key={index}
                className="flex flex-col items-center w-full relative"
              >
                {/* DOT */}
                <div
                  className={`h-7 w-7 rounded-full flex items-center justify-center text-[11px] font-medium
                    ${active ? "bg-black text-white" : "bg-gray-200 text-gray-500"}`}
                >
                  {index + 1}
                </div>

                {/* CONNECTOR */}
                {index < steps.length - 1 && (
                  <div
                    className={`absolute top-[14px] left-1/2 w-full h-[3px]
                      ${active ? "bg-black" : "bg-gray-300"}`}
                  />
                )}

                {/* LABEL */}
                <p className="text-[10px] mt-2 text-center w-full">
                  {label}
                </p>
              </div>
            );
          })}
        </div>

        {/* ================= CONTENT ================= */}
        {!isReviewed && (
          <div className="flex flex-col justify-center items-center py-20">
            <p className="text-gray-600 text-base mb-4">
              Mohon menunggu reviewer melakukan review…
            </p>
            <Loader2 className="animate-spin text-gray-700" size={42} />
          </div>
        )}

        {isReviewed && (
          <div className="space-y-6">

            <h2 className="text-xl font-semibold">
              Hasil Review
            </h2>

            {groupedReview.map((review, index) => (
              <div
                key={index}
                className="bg-white rounded-xl border shadow-sm p-6 space-y-4"
              >
                {/* HEADER */}
                <div className="flex justify-between items-start">
                  <div>
                    <p className="font-medium text-lg">
                      {journal.judul_makalah}
                    </p>
                    <p className="text-sm text-gray-500">
                      Reviewer: {review.reviewer?.name ?? "Reviewer"}
                    </p>
                  </div>

                  <span className="text-sm text-gray-600">
                    Status: <strong>{formatStatus(review.status)}</strong>
                  </span>
                </div>

                {/* ACTIONS */}
                <div className="flex justify-end gap-3 pt-4">
                  <Button
                    variant="outline"
                    onClick={() =>
                      window.location.href = route(
                        "registrasi.jurnal.downloadFormulir",
                        journal.id
                      )
                    }
                  >
                    Download Hasil Review
                  </Button>

                  {review.status === "menunggu_perbaikan" && (
                    <Button
                      className="bg-black text-white"
                      onClick={() =>
                        window.location.href = route(
                          "registrasi.jurnal.step5",
                          {
                            journal: journal.id,
                            review: review.review_id,
                          }
                        )
                      }
                    >
                      Lakukan Perbaikan
                    </Button>
                  )}
                </div>
              </div>
            ))}
          </div>
        )}

      </div>
    </AppLayout>
  );
}
