import AppLayout from "@/layouts/app-layout";
import { Head } from "@inertiajs/react";
import { route } from "ziggy-js";

export default function JurnalFinal({ papers, auth }) {
  return (
    <AppLayout>
      <Head title="Jurnal Finalisasi" />

      <div className="max-w-5xl mx-auto p-6 space-y-6">

        {/* HEADER */}
        <div className="bg-white p-6 rounded-xl shadow">
          <h1 className="text-3xl font-semibold">Hay, {auth?.name}</h1>
          <p className="text-gray-500 text-sm mt-1">
            Semua jurnal yang telah difinalisasi reviewer
          </p>
        </div>

        {/* LIST JURNAL */}
        {papers.map((p) => (
          <div
            key={p.id}
            className="w-full border rounded-xl bg-white shadow p-4 flex justify-between items-center"
          >
            <div>
              <p className="font-semibold">{p.journal.judul_makalah}</p>
              <p className="text-xs text-gray-500">{p.journal.user.name}</p>
            </div>

            <button
              className="px-3 py-1 border rounded-lg text-sm"
              onClick={() =>
                (window.location.href = route("review.jurnal.download", p.id))
              }
            >
              Download Jurnal
            </button>
          </div>
        ))}

        {papers.length === 0 && (
          <p className="text-center text-gray-500 mt-4">
            Belum ada jurnal finalisasi.
          </p>
        )}
      </div>
    </AppLayout>
  );
}
