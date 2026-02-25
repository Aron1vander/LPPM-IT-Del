import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { Loader2, CheckCircle2 } from "lucide-react";

export default function Step8Page({ journal, isApprovedLPPM }) {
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
            <Head title="Menunggu Konfirmasi LPPM" />

            <div className="pl-20 pr-10 pt-10 pb-20 w-full min-h-screen bg-gray-50">

                {/* TITLE */}
                <h1 className="text-3xl font-semibold text-center mb-12">
                    Menunggu Konfirmasi LPPM
                </h1>

                {/* ======================== PROGRESS BAR FINAL ======================== */}
                <div className="flex justify-between items-center mb-12 px-6">
                    {steps.map((label, index) => {
                        const active = index <= 4; // STEP 6 = Submit Artefak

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

                {/* ================== STATE MENUNGGU ================== */}
                {!isApprovedLPPM && (
                    <div className="flex flex-col items-center justify-center mt-20">
                        <Loader2 className="animate-spin text-gray-600" size={46} />
                        <p className="mt-6 text-gray-700 text-lg">
                            Menunggu konfirmasi dari LPPM...
                        </p>
                        <p className="mt-2 text-sm text-gray-500 max-w-xl text-center">
                            Setelah pengajuan dana disetujui oleh LPPM, Anda dapat
                            melanjutkan ke proses pencairan dana.
                        </p>
                    </div>
                )}

                {/* ================== SUDAH DISETUJUI LPPM ================== */}
                {isApprovedLPPM && (
                    <div className="mt-12 max-w-3xl mx-auto">
                        <div className="bg-green-50 border border-green-200 rounded-xl px-8 py-10 text-center shadow-sm">
                            <CheckCircle2 className="mx-auto text-green-600" size={60} />

                            <p className="mt-5 text-green-700 font-semibold text-xl">
                                Pengajuan Dana Disetujui LPPM!
                            </p>

                            <p className="text-gray-700 mt-3">
                                Silakan melanjutkan ke proses pencairan dana sesuai
                                prosedur yang berlaku.
                            </p>

                            <p className="text-sm text-gray-500 mt-2">
                                Simpan Formulir 4 dan dokumen lain sebagai bukti administrasi.
                            </p>

                             <button
                                  onClick={() => router.visit(route("registrasi.jurnal.step9", journal.id))}
                                  className="px-6 py-2 bg-black text-white rounded-lg mt-4"
                              >
                                  Lanjut ke Pencairan Dana
                              </button>
                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
