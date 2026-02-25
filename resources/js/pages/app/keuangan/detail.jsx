import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { Card, CardHeader, CardTitle } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import Swal from "sweetalert2";
import { useState } from "react";

export default function Detail({ journal, user, artefak, transaction }) {

    const [showModal, setShowModal] = useState(false);
    const [file, setFile] = useState(null);

    // ===============================================
    // SUBMIT PEMBAYARAN
    // ===============================================
    const submitPayment = () => {
        const formData = new FormData();
        formData.append("bukti_transaksi", file);

        router.post(
            route("keuangan.jurnal.upload-transfer", journal.id),
            formData,
            {
                forceFormData: true,
                onSuccess: () => {
                    setShowModal(false);

                    Swal.fire({
                        icon: "success",
                        title: "Dana Berhasil Dicairkan!",
                        text: "Bukti pembayaran telah berhasil diunggah.",
                        confirmButtonColor: "#4F46E5",
                    });
                },
            }
        );
    };

    // ===============================================
    // DOKUMEN YANG DITAMPILKAN
    // ===============================================
    const dokumen = [
        {
            name: "Form 4 - Surat Permohonan Dana",
            status: "Lengkap",
            link: route("registrasi.jurnal.formulir4", journal.id),
        },
        {
            name: "Invoice / Surat Permohonan Dana",
            status: artefak?.surat_permohonan_dana ? "Lengkap" : "Tidak Ada",
            link: artefak?.surat_permohonan_dana
                ? `/storage/${artefak.surat_permohonan_dana}`
                : null,
        },
        {
            name: "LOA / Bukti Artikel Diterima",
            status: artefak?.diterima ? "Lengkap" : "Tidak Ada",
            link: artefak?.diterima
                ? route("artefak.download", [artefak.id, "diterima"])
                : null,
        },
    ];

    const sudahDibayar = transaction?.status === "sudah_dicairkan";

    return (
        <AppLayout>
            <Head title="Detail Pencairan Dana" />

            {/* ===============================================
                HEADER
            =============================================== */}
            <Card className="p-6 mb-4">
                <CardHeader className="p-0">
                    <CardTitle className="text-xl font-semibold">
                        Detail Pengajuan Dana Jurnal
                    </CardTitle>
                </CardHeader>
            </Card>

            {/* ===============================================
                INFORMASI UMUM
            =============================================== */}
            <Card className="p-6 mb-4">
                <p className="font-semibold mb-2 text-lg">Informasi Umum Jurnal</p>
                <div className="border-t mb-4" />

                <div className="grid grid-cols-2 gap-y-3 text-sm">
                    <p className="font-medium">Dosen Pengaju</p>
                    <p>{user?.nama ?? "-"}</p>

                    <p className="font-medium">Judul Jurnal</p>
                    <p>{journal.judul_makalah ?? "-"}</p>

                    <p className="font-medium">Nama Jurnal</p>
                    <p>{journal.nama_jurnal ?? "-"}</p>

                    <p className="font-medium">Status Pengajuan</p>
                    <p className="font-semibold text-blue-700">
                        {journal.status_label}
                    </p>

                    {transaction && (
                        <>
                            <p className="font-medium">Status Pembayaran</p>
                            <p className={sudahDibayar ? "text-green-700 font-semibold" : "text-red-700"}>
                                {sudahDibayar ? "Sudah Dicairkan" : "Menunggu Pencairan"}
                            </p>
                        </>
                    )}
                </div>
            </Card>

            {/* ===============================================
                DOKUMEN WAJIB
            =============================================== */}
            <Card className="p-6 mb-4">
                <p className="font-semibold mb-2 text-lg">Dokumen Wajib</p>
                <div className="border-t mb-4" />

                <table className="w-full border-collapse text-sm">
                    <thead>
                        <tr className="border bg-gray-100">
                            <th className="p-2 border">Dokumen</th>
                            <th className="p-2 border">Status</th>
                            <th className="p-2 border text-center">File</th>
                        </tr>
                    </thead>

                    <tbody>
                        {dokumen.map((doc, i) => (
                            <tr key={i} className="border">
                                <td className="p-2 border">{doc.name}</td>
                                <td className="p-2 border">
                                    {doc.status === "Lengkap"
                                        ? "✔️ Lengkap"
                                        : "❌ Tidak Ada"}
                                </td>
                                <td className="p-2 border text-center">
                                    {doc.link ? (
                                        <a
                                            href={doc.link}
                                            target="_blank"
                                            className="text-blue-600 underline" rel="noreferrer"
                                        >
                                            Unduh File
                                        </a>
                                    ) : (
                                        "-"
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </Card>

            {/* ===============================================
                TOMBOL PEMBAYARAN
            =============================================== */}
            <div className="flex justify-center mb-6">
                {!sudahDibayar ? (
                    <Button
                        className="bg-black text-white px-6"
                        onClick={() => setShowModal(true)}
                    >
                        Lakukan Pembayaran
                    </Button>
                ) : (
                    <p className="text-green-700 font-semibold text-lg">
                        Dana Sudah Dicairkan ✔️
                    </p>
                )}
            </div>

            {/* ===============================================
                TOMBOL KEMBALI
            =============================================== */}
            <div className="flex justify-center">
                <Button
                    variant="outline"
                    onClick={() => router.visit(route("keuangan.pencairan"))}
                >
                    Kembali
                </Button>
            </div>

            {/* ===============================================
                MODAL UPLOAD
            =============================================== */}
            {showModal && (
                <div className="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50">
                    <div className="bg-white p-8 rounded-xl w-[500px] shadow-xl border">

                        <h2 className="text-center text-xl font-semibold mb-6">
                            Upload Bukti Pembayaran
                        </h2>

                        <input
                            type="file"
                            className="border w-full p-2 rounded mb-4"
                            onChange={(e) => setFile(e.target.files[0])}
                        />

                        <div className="flex justify-between mt-6">
                            <Button variant="outline" onClick={() => setShowModal(false)}>
                                Batal
                            </Button>

                            <Button
                                className="bg-black text-white"
                                disabled={!file}
                                onClick={submitPayment}
                            >
                                Upload
                            </Button>
                        </div>

                    </div>
                </div>
            )}
        </AppLayout>
    );
}
