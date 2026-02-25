import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { CheckCircle2 } from "lucide-react";
import { Button } from "@/components/ui/button";

export default function RegisterPageSepuluh() {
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
            <Head title="Proses Selesai" />

            <div className="pl-20 pr-10 pt-10 pb-20 w-full min-h-screen bg-gray-50">

                {/* TITLE */}
                <h1 className="text-3xl font-semibold text-center mb-10">
                    Dana Publikasi Telah Dicairkan
                </h1>

                 {/* ======================== PROGRESS BAR FINAL ======================== */}
                <div className="flex justify-between items-center mb-12 px-6">
                    {steps.map((label, index) => {
                        const active = index <= 7;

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
                <div className="max-w-3xl mx-auto bg-white rounded-xl shadow-sm border p-10 text-center">
                    <CheckCircle2 className="mx-auto text-green-600" size={70} />
                    <p className="mt-6 text-green-700 font-semibold text-2xl">
                        Dana Publikasi Sudah Dicairkan 🎉
                    </p>

                    <p className="text-gray-600 mt-3">
                        Selamat, seluruh proses pengajuan pendanaan publikasi jurnal
                        telah <span className="font-semibold">selesai</span>.
                    </p>
                    <p className="text-gray-600 mt-1">
                        Silakan lanjutkan kegiatan penelitian dan publikasi Anda. Selamat bekerja!
                    </p>

                    <div className="mt-8 flex justify-center">
                        <Button
                            className="bg-black text-white px-6"
                            onClick={() => router.visit(route("registrasi.jurnal"))}
                        >
                            Kembali ke Daftar Pengajuan
                        </Button>
                    </div>
                </div>
            </div>
        </AppLayout>
    );
}
