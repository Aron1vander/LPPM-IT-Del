import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Loader2, FileText, CheckCircle2, ArrowRight } from "lucide-react";
import { route } from "ziggy-js";

export default function RegisterPageTujuh({ journal, isConfirmedKaprodi, formulir4 }) {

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



    const handleDownloadFormulir4 = () => {
        if (!formulir4) return;
        window.location.href = formulir4;
    };

    const goToStep8 = () => {
        router.visit(route("registrasi.jurnal.step8", journal.id));
    };

    return (
        <AppLayout>
            <Head title="Pencairan Dana Registrasi Jurnal" />

            <div className="pl-20 pr-10 pt-10 pb-20 w-full min-h-screen">

                {/* TITLE */}
                <h1 className="text-3xl font-semibold text-center mb-12">
                    Pengajuan Dana Registrasi Jurnal
                </h1>

                {/* ======================== PROGRESS BAR FINAL ======================== */}
                <div className="flex justify-between items-center mb-12 px-6">
                    {steps.map((label, index) => {
                        const active = index <= 3; // STEP 6 = Submit Artefak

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

                {/* ================== MENUNGGU KONFIRMASI ================== */}
                {!isConfirmedKaprodi && (
                    <div className="flex flex-col justify-center items-center mt-20 mb-10">
                        <p className="text-gray-600 text-lg mb-3">
                            Menunggu konfirmasi dari Kepala Prodi...
                        </p>
                        <Loader2 className="animate-spin text-gray-700" size={40} />
                    </div>
                )}

                {/* ================== SUDAH DISETUJUI ================== */}
                {isConfirmedKaprodi && (
                    <div className="flex flex-col justify-center items-center mt-20">

                        <CheckCircle2 className="text-green-600" size={60} />

                        <p className="text-green-700 font-semibold text-xl mt-4">
                            Jurnal telah dikonfirmasi oleh Kepala Prodi!
                        </p>

                        <p className="text-gray-600 mt-3 mb-8 text-center">
                            Silakan unduh Formulir 4 lalu lanjutkan proses ke tahap berikutnya.
                        </p>

                        <div className="flex flex-col items-center gap-4 mt-6">

                            {/* Download Formulir 4 */}
                            <Button
                                className="bg-black text-white px-6 py-3 w-56 inline-flex items-center justify-center gap-2"
                                onClick={handleDownloadFormulir4}
                            >
                                <FileText size={16} />
                                Unduh Formulir 4
                            </Button>

                            {/* Lanjut ke Step 8 */}
                            <Button
                                className="bg-green-600 text-white px-6 py-3 w-56 inline-flex items-center justify-center gap-2"
                                onClick={goToStep8}
                            >
                                Lanjut
                                <ArrowRight size={16} />
                            </Button>

                        </div>
                    </div>
                )}
            </div>
        </AppLayout>
    );
}
