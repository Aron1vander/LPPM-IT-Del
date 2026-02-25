import AppLayout from "@/layouts/app-layout";
import { Head, usePage, router } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { route } from "ziggy-js";
import { useState } from "react";
import Swal from "sweetalert2";

export default function ReviewJurnal() {
  const { pageName, journal, pengaju, review } = usePage().props;

  // Default 4 catatan
  const [notes, setNotes] = useState(["", "", "", ""]);

  const addNote = () => {
    setNotes([...notes, ""]);
  };

  const updateNote = (index, value) => {
    const newNotes = [...notes];
    newNotes[index] = value;
    setNotes(newNotes);
  };

  const submitReview = () => {
    const formattedNotes = notes
      .filter((n) => n.trim() !== "")
      .map((n) => ({
        catatan: n,
        kategori: "minor",
        nilai: null,
      }));

    router.post(
      route("review.jurnal.submit", review.id),
      { notes: formattedNotes },
      {
        onSuccess: () => {
          Swal.fire({
            title: "Berhasil Mengirim Catatan Review!",
            text: "Dosen Pengaju akan menerima notifikasi bahwa jurnalnya sudah direview.",
            icon: "success",
            confirmButtonColor: "#2563EB",
            confirmButtonText: "OK",
          }).then(() => {
            window.location.href = route("review.jurnal.disetujui");
          });
        },
      }
    );
  };

  // Lock halaman jika review sudah dikirim & status bukan untuk direview lagi
  const isSubmitted = !["disetujui", "menunggu_direview"].includes(review.status);

  return (
    <AppLayout>
      <Head title={pageName} />

      <div className="mx-auto max-w-4xl p-6 space-y-6">
        <h1 className="text-2xl font-semibold">{pageName}</h1>

        <div className="bg-white p-6 rounded-xl shadow space-y-6">
          {/* INFO JURNAL */}
          <div>
            <h2 className="text-xl font-bold">{journal.judul_makalah}</h2>
            <p className="text-sm text-gray-500 mt-1">
              Pengaju: {pengaju.name}
            </p>

            <Button
              className="mt-4"
              variant="outline"
              onClick={() =>
                (window.location.href = route(
                  "review.jurnal.download",
                  review.id
                ))
              }
            >
              Download Jurnal
            </Button>
          </div>

          {/* FORM CATATAN */}
          {!isSubmitted && (
            <>
              <div className="space-y-4">
                {notes.map((note, index) => (
                  <div key={index}>
                    <label className="text-sm font-medium">
                      Catatan {index + 1}
                    </label>
                    <input
                      type="text"
                      value={note}
                      onChange={(e) => updateNote(index, e.target.value)}
                      className="w-full border rounded-lg px-3 py-2 mt-1"
                      placeholder={`Masukkan Catatan ${index + 1}`}
                    />
                  </div>
                ))}

                <div className="text-right">
                  <Button onClick={addNote} variant="outline">
                    Tambah Catatan
                  </Button>
                </div>
              </div>

              {/* BUTTON SUBMIT */}
              <div className="flex justify-between mt-6">
                <Button variant="outline" onClick={() => history.back()}>
                  Kembali
                </Button>

                <Button
                  className="bg-black text-white px-6"
                  onClick={submitReview}
                >
                  Submit Review
                </Button>
              </div>
            </>
          )}

          {/* HALAMAN TERKUNCI */}
          {isSubmitted && (
            <div className="p-4 bg-gray-100 text-gray-600 rounded-md text-sm">
              Review sudah disubmit dan halaman ini terkunci.
            </div>
          )}
        </div>
      </div>
    </AppLayout>
  );
}
