import AppLayout from "@/layouts/app-layout";
import { Head } from "@inertiajs/react";
import { Loader2, CheckCircle2 } from "lucide-react";

export default function RegisterPageSembilan({ isPaid }) {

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
            <Head title="Pencairan Dana" />

            <div className="pl-20 pr-10 pt-10 pb-20 w-full min-h-screen bg-gray-50">

                {/* TITLE */}
                <h1 className="text-3xl font-semibold text-center mb-10">
                    Pencairan Dana Publikasi
                </h1>

                 {/* ======================== PROGRESS BAR FINAL ======================== */}
                <div className="flex justify-between items-center mb-12 px-6">
                    {steps.map((label, index) => {
                        const active = index <= 5;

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

                {/* CONTENT */}
                   {/* JIKA BELUM DICAIRKAN */}
                    {!isPaid && (
                        <div className="flex flex-col items-center justify-center mt-20">
                            <Loader2 className="animate-spin text-gray-600" size={46} />
                            <p className="mt-6 text-gray-700 text-lg">
                                Menunggu dana dicairkan oleh Keuangan...
                            </p>
                        </div>
                    )}

                    {/* JIKA SUDAH DICAIRKAN */}
                    {isPaid && (
                        <div className="text-center py-10">
                            <CheckCircle2 className="mx-auto text-green-600" size={60} />
                            <p className="mt-6 text-green-700 font-semibold text-xl">
                                Dana Publikasi Telah Dicairkan!
                            </p>
                            <p className="text-gray-600 mt-2">
                                Silakan cek notifikasi dari bagian keuangan atau rekening Anda.
                            </p>
                        </div>
                    )}

                </div>
        </AppLayout>
    );
}
