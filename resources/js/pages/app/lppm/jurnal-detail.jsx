import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { useState } from "react";
import Swal from "sweetalert2";

export default function JurnalDetailLPPM({ journal, user, artefak }) {

    const [showModal, setShowModal] = useState(false);
    const [file, setFile] = useState(null);

    const submitForm = () => {
        const formData = new FormData();
        formData.append("surat_permohonan", file);

        router.post(
            route("registrasi.jurnal.upload-surat", journal.id),
            formData,
            {
                forceFormData: true,
                onSuccess: () => {
                    setShowModal(false);

                    Swal.fire({
                        html: `
                            <h2 style="font-size:20px; font-weight:600; margin-bottom: 10px;">
                                Berhasil Upload Surat Permohonan Dana!
                            </h2>
                            <p style="font-size:15px;">
                                Keuangan akan menerima notifikasi agar segera melakukan pencairan.
                            </p>
                        `,
                        confirmButtonText: "OK",
                        confirmButtonColor: "#4F46E5",
                        width: "600px",
                        padding: "30px",
                        backdrop: `rgba(0,0,0,0.45) blur(6px)`
                    });
                }
            }
        );
    };

    // ==============================
    // DEFINISI DOWNLOAD DOKUMEN
    // ==============================
    const rows = [
        {
            doc: "Form 1",
            desc: "Catatan Review Reviewer",
            hasFile: true,
            link: route("registrasi.jurnal.downloadFormulir", journal.id)
        },
        {
            doc: "Form 2",
            desc: "Surat Pernyataan Telah Melakukan Perbaikan",
            hasFile: true,
            link: route("registrasi.jurnal.downloadFormulir2", journal.id)
        },
        {
            doc: "Form 4",
            desc: "Surat Permohonan Pendanaan Publikasi Jurnal",
            hasFile: true,
            link: route("registrasi.jurnal.formulir4", journal.id)
        },
        {
            doc: "LOA",
            desc: "Surat Makalah Diterima",
            hasFile: artefak?.diterima ? true : false,
            link: artefak?.diterima
                ? route("artefak.download", [artefak.id, "diterima"])
                : null
        }
    ];

    return (
        <AppLayout>
            <Head title="Detail Jurnal" />

            <div className="px-10 py-10">

                {/* HEADER */}
                <div className="bg-white shadow-sm border rounded-xl p-6 mb-6">
                    <h1 className="text-2xl font-semibold">Detail Jurnal</h1>
                </div>

                {/* INFORMASI JURNAL */}
                <div className="bg-white shadow-sm border rounded-xl p-6 mb-6">
                    <h2 className="font-semibold text-lg mb-4">Informasi Umum Jurnal</h2>
                    <table className="text-sm w-full">
                        <tbody>
                            <tr>
                                <td className="font-medium w-40">Dosen Pengaju</td>
                                <td>{user?.nama ?? "-"}</td>
                            </tr>
                            <tr>
                                <td className="font-medium">Judul Jurnal</td>
                                <td>{journal.judul_makalah ?? "-"}</td>
                            </tr>
                            <tr>
                                <td className="font-medium">Nama Jurnal</td>
                                <td>{journal.nama_jurnal ?? "-"}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                {/* DOKUMEN WAJIB */}
                <div className="bg-white shadow-sm border rounded-xl p-6">
                    <h2 className="font-semibold text-lg mb-4">Dokumen Wajib</h2>

                    <table className="w-full text-sm border">
                        <thead className="bg-gray-100">
                            <tr>
                                <th className="border p-2">Dokumen</th>
                                <th className="border p-2">Deskripsi</th>
                                <th className="border p-2 text-center">File</th>
                                <th className="border p-2 text-center">Lengkap?</th>
                            </tr>
                        </thead>

                        <tbody>
                            {rows.map((row, index) => (
                                <tr key={index}>
                                    <td className="border p-2">{row.doc}</td>
                                    <td className="border p-2">{row.desc}</td>
                                    <td className="border p-2 text-center">
                                        {row.hasFile ? (
                                            <a
                                                href={row.link}
                                                target="_blank"
                                                className="text-blue-600 underline" rel="noreferrer"
                                            >
                                                Unduh
                                            </a>
                                        ) : "-"}
                                    </td>
                                    <td className="border p-2 text-center">
                                        {row.hasFile ? "✔️" : "❌"}
                                    </td>
                                </tr>
                            ))}
                        </tbody>
                    </table>

                    {/* BUTTONS */}
                    <div className="flex justify-between mt-6">
                        <button
                            onClick={() => router.visit(route("lppm.pengajuan-dana"))}
                            className="px-4 py-2 border rounded-lg"
                        >
                            Kembali
                        </button>

                        <button
                            onClick={() => setShowModal(true)}
                            className="px-4 py-2 bg-black text-white rounded-lg"
                        >
                            Upload Surat Permohonan
                        </button>
                    </div>
                </div>
            </div>

            {/* MODAL UPLOAD */}
            {showModal && (
                <div className="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50">
                    <div className="bg-white p-10 rounded-xl w-[550px] shadow-xl border">

                        <h2 className="text-center text-xl font-semibold mb-6">
                            Upload Surat Permohonan Dana
                        </h2>

                        <input
                            type="file"
                            className="border w-full p-2 rounded mb-4"
                            onChange={(e) => setFile(e.target.files[0])}
                        />

                        <div className="flex justify-between mt-6">
                            <button
                                className="px-6 py-2 border rounded-lg"
                                onClick={() => setShowModal(false)}
                            >
                                Batal
                            </button>

                            <button
                                className="px-6 py-2 bg-black text-white rounded-lg"
                                disabled={!file}
                                onClick={submitForm}
                            >
                                Upload
                            </button>
                        </div>

                    </div>
                </div>
            )}
        </AppLayout>
    );
}
