import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { useState } from "react";
import { route } from "ziggy-js";
import {
    CheckCircle,
    ChevronRight,
    UploadCloud,
    FileText,
} from "lucide-react";

export default function RegisterPageEnam({ journal, artefak, reviewers = [] }) {
    const [showModal, setShowModal] = useState(false);

    const [files, setFiles] = useState({
        review_dosen: null,
        submit_paper: null,
        diterima: null,
        catatan_panitia: null,
        bukti_seminar: null,
        softcopy_final: null,
    });

    const handleSubmit = () => {
        const formData = new FormData();
        Object.keys(files).forEach((key) => {
            if (files[key]) formData.append(key, files[key]);
        });

        router.post(route("registrasi.jurnal.step6.submit", journal.id), formData, {
            forceFormData: true,
            onSuccess: () => setShowModal(false),
        });
    };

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

    return (
        <AppLayout>
            <Head title="Submit Artefak Jurnal" />

            <div className="pl-20 pr-10 pt-12 pb-24 w-full max-w-5xl mx-auto">

                {/* ======================== PROGRESS BAR FINAL ======================== */}
                <div className="flex justify-between items-center mb-12 px-6">
                    {steps.map((label, index) => {
                        const active = index <= 2; // STEP 6 = Submit Artefak

                        return (
                            <div key={index} className="flex flex-col items-center w-full relative">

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
                                        className={`absolute top-[14px] left-[60%] h-[3px] w-full 
                                            ${active ? "bg-black" : "bg-gray-300"}`}
                                    />
                                )}

                                {/* LABEL */}
                                <p className="text-[10px] mt-2 text-center w-full">{label}</p>
                            </div>
                        );
                    })}
                </div>

                {/* ======================== PANEL FINALISASI ======================== */}
                {reviewers.length > 0 && (
                    <div className="bg-[#f0fdf4] border border-[#bbf7d0] rounded-xl p-6 shadow-sm mb-10">
                        <div className="flex items-center gap-3">
                            <CheckCircle className="text-green-600 h-6 w-6" />
                            <p className="text-green-700 font-semibold text-lg">
                                Jurnal telah difinalisasi oleh reviewer.
                            </p>
                        </div>

                        <p className="text-sm text-green-800 mt-1">
                            Silakan unduh Formulir 2 untuk melanjutkan proses.
                        </p>

                        <div className="mt-4 rounded-lg overflow-hidden border bg-white">
                            {reviewers.map((rev, index) => (
                                <div
                                    key={rev.id}
                                    className={`flex items-center justify-between px-4 py-3 hover:bg-gray-50 cursor-pointer transition
                                        ${index !== reviewers.length - 1 ? "border-b" : ""}`}
                                    onClick={() =>
                                        (window.location.href = route(
                                            "registrasi.jurnal.downloadFormulir2",
                                            rev.id
                                        ))
                                    }
                                >
                                    <div className="flex items-center gap-2">
                                        <FileText className="h-4 w-4 text-gray-500" />
                                        <span className="text-sm">
                                            Formulir 2 — {rev.reviewer?.name}
                                        </span>
                                    </div>

                                    <ChevronRight className="h-4 w-4 text-gray-400" />
                                </div>
                            ))}
                        </div>

                        <p className="text-xs text-green-700 mt-3">
                            Setelah mengunduh seluruh Formulir 2, silakan upload artefak sesuai Formulir 4.
                        </p>
                    </div>
                )}

                {/* ======================== UPLOAD BUTTON ======================== */}
                <Button
                    className="bg-black text-white px-5 py-2 rounded-lg shadow hover:opacity-90 transition flex items-center gap-2"
                    onClick={() => setShowModal(true)}
                >
                    <UploadCloud className="h-4 w-4" />
                    Upload Artefak
                </Button>

                {/* ======================== ARTEFAK TERSIMPAN ======================== */}
                {artefak && (
                    <div className="mt-10 bg-white border rounded-xl p-6 shadow-sm">
                        <h2 className="text-xl font-semibold mb-5">Artefak Tersimpan</h2>

                        <div className="grid grid-cols-2 gap-6">
                            {[
                                ["review_dosen", "Bukti Review Dosen"],
                                ["submit_paper", "Bukti Submit Paper"],
                                ["diterima", "Bukti Makalah Diterima"],
                                ["catatan_panitia", "Catatan Reviewer Panitia"],
                                ["bukti_seminar", "Bukti Registrasi Keikutsertaan"],
                                ["softcopy_final", "Softcopy Final Paper"],
                            ].map(([key, label]) => (
                                <div key={key} className="p-3 border rounded-lg hover:bg-gray-50 transition">
                                    <p className="font-medium text-sm mb-1">{label}</p>

                                    {artefak[key] ? (
                                        <a
                                            href={route("artefak.download", [artefak.id, key])}
                                            className="text-blue-600 underline text-sm"
                                        >
                                            Download File
                                        </a>
                                    ) : (
                                        <p className="text-sm text-gray-500">Belum diunggah</p>
                                    )}
                                </div>
                            ))}
                        </div>
                    </div>
                )}

                {/* ======================== NEXT BUTTON ======================== */}
                <div className="flex justify-end mt-10">
                    <Button
                        className="bg-black text-white px-6 py-2 rounded-lg shadow hover:opacity-90"
                        onClick={() =>
                            (window.location.href = route("registrasi.jurnal.step7", journal.id))
                        }
                    >
                        Lanjut
                    </Button>
                </div>
            </div>

            {/* ======================== MODAL UPLOAD ======================== */}
            {showModal && (
                <div className="fixed inset-0 bg-black/40 backdrop-blur-sm flex items-center justify-center z-50">
                    <div className="bg-white w-[480px] p-6 rounded-xl shadow-xl">

                        <h2 className="text-lg font-semibold mb-4">Upload Artefak</h2>

                        <div className="space-y-4 h-[350px] overflow-y-auto pr-1">
                            {[
                                ["review_dosen", "Bukti Review Dosen"],
                                ["submit_paper", "Bukti Submit Paper"],
                                ["diterima", "Bukti Makalah Diterima"],
                                ["catatan_panitia", "Catatan Reviewer Panitia"],
                                ["bukti_seminar", "Bukti Registrasi Keikutsertaan"],
                                ["softcopy_final", "Softcopy Final Paper"],
                            ].map(([key, label]) => (
                                <label key={key} className="block">
                                    <p className="text-sm font-medium mb-1">{label}</p>
                                    <input
                                        type="file"
                                        className="w-full border rounded-lg px-3 py-2 text-sm"
                                        onChange={(e) =>
                                            setFiles({ ...files, [key]: e.target.files[0] })
                                        }
                                    />
                                </label>
                            ))}
                        </div>

                        <div className="flex justify-end gap-3 mt-6">
                            <Button variant="outline" onClick={() => setShowModal(false)}>
                                Batal
                            </Button>
                            <Button className="bg-black text-white" onClick={handleSubmit}>
                                Simpan Artefak
                            </Button>
                        </div>
                    </div>
                </div>
            )}
        </AppLayout>
    );
}
