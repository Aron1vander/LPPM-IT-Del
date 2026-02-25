import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { route } from "ziggy-js";
import { Button } from "@/components/ui/button";
import {
    FileDown,
    CheckCircle2,
    ArrowLeft,
    FileText,
    ClipboardList,
} from "lucide-react";
import { useState } from "react";

export default function ReviewArtefakKaprodi({ journal, artefak, pageName }) {
    const [submitting, setSubmitting] = useState(false);

    const fields = [
        { key: "review_dosen", label: "Review Dosen" },
        { key: "submit_paper", label: "Bukti Submit Paper" },
        { key: "diterima", label: "Surat Keterangan Diterima" },
        { key: "catatan_panitia", label: "Catatan Panitia" },
        { key: "bukti_seminar", label: "Bukti Seminar" },
        { key: "softcopy_final", label: "Softcopy Akhir Makalah" },
    ];

    const goBack = () => {
        router.visit(route("persetujuan.kaprodi.jurnal"));
    };

    const downloadArtefak = (field) => {
        window.open(
            route("kaprodi.jurnal.artefak.download", [
                artefak.id,
                field,
            ]),
            "_blank"
        );
    };


    const handleApprove = () => {
        setSubmitting(true);
        router.post(route("kaprodi.jurnal.approve", journal.id), {}, {
            onFinish: () => setSubmitting(false),
            onSuccess: () => router.visit(route("persetujuan.kaprodi.jurnal")),
        });
    };

    return (
        <AppLayout>
            <Head title={pageName || "Review Artefak Jurnal"} />

            <div className="pt-8 pb-24 px-12 w-full bg-gray-50 min-h-screen">

                {/* Back Button + Title */}
                <button
                    onClick={goBack}
                    className="flex items-center gap-1 text-xs text-gray-500 hover:text-gray-700 mb-2"
                >
                    <ArrowLeft className="w-3 h-3" />
                    Kembali ke daftar jurnal
                </button>

                <h1 className="text-2xl font-semibold mb-8">
                    Review Artefak — Pengajuan Dana Jurnal
                </h1>

                {/* MAIN GRID */}
                <div className="grid grid-cols-3 gap-6">

                    {/* ======================= INFORMASI JURNAL ======================= */}
                    <div className="col-span-2 bg-white rounded-xl border shadow-sm p-6">
                        <div className="flex items-start gap-4">

                            <div className="h-10 w-10 rounded-full bg-black flex items-center justify-center">
                                <ClipboardList className="w-4 h-4 text-white" />
                            </div>

                            <div className="space-y-1">
                                <p className="text-xs text-gray-500 font-medium">Informasi Umum</p>

                                <h2 className="text-lg font-semibold">
                                    {journal?.judul_makalah || "Judul belum diisi"}
                                </h2>

                                <p className="text-xs text-gray-600">
                                    Nama Jurnal: <span className="font-medium">{journal?.nama_jurnal || "-"}</span>
                                </p>

                                <p className="text-xs text-gray-600">
                                    Website: <span className="font-medium">{journal?.website || "-"}</span>
                                </p>

                                <p className="text-xs text-gray-600">
                                    Status Saat Ini:{" "}
                                    <span className="font-semibold">{journal?.status_label || "-"}</span>
                                </p>
                            </div>
                        </div>
                    </div>

                    {/* ======================= PANEL SETUJUI ======================= */}
                    <div className="bg-white rounded-xl border shadow-sm p-6 text-center">
                        <CheckCircle2 className="w-10 h-10 text-emerald-500 mx-auto mb-3" />

                        <p className="text-sm font-semibold mb-1">Konfirmasi Persetujuan</p>

                        <p className="text-xs text-gray-500 leading-tight mb-5">
                            Setelah Anda menyetujui, dosen dapat melanjutkan
                            ke proses pencairan dana.
                        </p>

                        <Button
                            className="w-full flex items-center justify-center gap-2"
                            disabled={submitting}
                            onClick={handleApprove}
                        >
                            {submitting ? "Menyimpan..." : (
                                <>
                                    <CheckCircle2 className="w-4 h-4" />
                                    Setujui Pengajuan
                                </>
                            )}
                        </Button>
                    </div>
                </div>

                {/* ======================= LIST ARTEFAK ======================= */}
                <div className="mt-10 bg-white rounded-xl border shadow-sm p-6">

                    <h3 className="text-sm font-semibold mb-1">Artefak Pendukung</h3>
                    <p className="text-xs text-gray-500 mb-4">
                        Dokumen berikut diunggah oleh pengaju sebagai bukti proses publikasi jurnal.
                    </p>

                    <div className="divide-y text-sm">
                        {fields.map((field) => {
                            const uploaded = Boolean(artefak?.[field.key]);

                            return (
                                <div
                                    key={field.key}
                                    className="flex items-center justify-between py-3 hover:bg-gray-50 rounded transition"
                                >
                                    <div className="flex items-center gap-2">
                                        <FileText className="w-4 h-4 text-gray-400" />
                                        {field.label}
                                    </div>

                                    {uploaded ? (
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            onClick={() => downloadArtefak(field.key)}
                                            className="flex items-center gap-1"
                                        >
                                            <FileDown className="w-3 h-3" />
                                            Download
                                        </Button>
                                    ) : (
                                        <span className="text-[11px] text-gray-400 italic">
                                            Belum diunggah
                                        </span>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
