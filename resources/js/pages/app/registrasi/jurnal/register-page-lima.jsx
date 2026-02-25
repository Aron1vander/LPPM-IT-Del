import AppLayout from "@/layouts/app-layout";
import { route } from "ziggy-js";
import { Button } from "@/components/ui/button";
import { useState } from "react";
import { router } from "@inertiajs/react";

export default function RegisterPageLima({ journal, hasil, reviewer, reviewId }) {

  const [statusPerbaikan, setStatusPerbaikan] = useState(
    hasil.map((h) => h.status_perbaikan ?? "")
  );

  const [file, setFile] = useState(null);

  const updateStatus = (index, value) => {
    const copy = [...statusPerbaikan];
    copy[index] = value;
    setStatusPerbaikan(copy);
  };

  const submitPerbaikan = () => {
    const formData = new FormData();
    formData.append("file_perbaikan", file);
    formData.append("status_perbaikan", JSON.stringify(statusPerbaikan));

    router.post(
      route("registrasi.jurnal.step5.submit", {
        journal: journal.id,
        review: reviewId
      }),
      formData
    );
  };

  return (
    <AppLayout>
      <div className="p-12">
        <h1 className="text-2xl font-semibold mb-6">
          Perbaikan Paper - Reviewer {reviewer?.name}
        </h1>

        {/* UPLOAD FILE */}
        <div className="mb-6">
          <label className="font-medium">Upload Paper Perbaikan</label>
          <input
            type="file"
            className="border rounded p-2 ml-4"
            onChange={(e) => setFile(e.target.files[0])}
          />
        </div>

        {/* TABEL CATATAN */}
        <table className="w-full border rounded mb-6">
          <thead className="bg-gray-100">
            <tr>
              <th className="p-2 border">Catatan Reviewer</th>
              <th className="p-2 border">Status Perbaikan</th>
            </tr>
          </thead>
          <tbody>
            {hasil.map((h, idx) => (
              <tr key={idx}>
                <td className="border p-2 w-1/2">{h.catatan}</td>
                <td className="border p-2">
                  <input
                    type="text"
                    placeholder="Isi status perbaikan..."
                    className="border rounded w-full px-2 py-1"
                    value={statusPerbaikan[idx]}
                    onChange={(e) => updateStatus(idx, e.target.value)}
                  />
                </td>
              </tr>
            ))}
          </tbody>
        </table>

        {/* SUBMIT */}
        <div className="flex justify-end mt-6">
          <Button className="bg-black text-white px-6" onClick={submitPerbaikan}>
            Submit Perbaikan
          </Button>
        </div>
      </div>
    </AppLayout>
  );
}
