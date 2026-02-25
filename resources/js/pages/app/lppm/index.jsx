import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Search, ChevronRight } from "lucide-react";
import { route } from "ziggy-js";

export default function PengajuanDana({ journals }) {
    return (
        <AppLayout>
            <Head title="Pengajuan Dana (LPPM)" />

            <div className="pl-20 pr-10 pt-10 pb-20 w-full">

                <h1 className="text-3xl font-semibold mb-10">
                    Daftar Pengajuan Dana
                </h1>

                {/* Search + Filter */}
                <div className="flex justify-between mb-6">
                    <div className="flex items-center border rounded-lg px-3 py-1 bg-white w-64">
                        <Search className="h-4 w-4 text-gray-400" />
                        <input
                            type="text"
                            placeholder="Search"
                            className="outline-none ml-2 text-sm w-full"
                        />
                    </div>

                    <Button variant="outline">Filter</Button>
                </div>

                {/* LIST */}
                <div className="space-y-4">
                    {journals.map((item) => {
                        const hasUploadedSurat = item.has_uploaded_surat;
                        const isDone = item.is_done;

                        let statusText = "Menunggu Upload Surat Permohonan";

                        if (hasUploadedSurat && !isDone) {
                            statusText = "Menunggu Konfirmasi Keuangan";
                        }

                        if (isDone) {
                            statusText = "Sudah Disetujui / Selesai";
                        }

                        return (
                            <div
                                key={item.id}
                                className="w-full max-w-[900px] border rounded-xl bg-white shadow-sm p-4"
                            >
                                <div className="flex justify-between items-start">

                                    {/* LEFT INFO */}
                                    <div className="flex items-start gap-3">
                                        <div className="h-8 w-8 rounded-full bg-black flex items-center justify-center">
                                            <ChevronRight className="h-4 w-4 text-white -rotate-90" />
                                        </div>

                                        <div>
                                            <p className="font-medium text-[15px]">{item.title}</p>
                                            <p className="text-xs text-gray-500 mt-1">
                                                Pengaju: {item.pengaju}
                                            </p>
                                        </div>
                                    </div>

                                    {/* RIGHT STATUS */}
                                    <div className="text-right text-[11px] text-gray-500">
                                        <p>
                                            Status :
                                            {isDone ? (
                                                <span className="text-green-700 font-semibold ml-1">
                                                    {statusText}
                                                </span>
                                            ) : (
                                                <span className="ml-1 text-red-500">
                                                    {statusText}
                                                </span>
                                            )}
                                        </p>
                                        <p className="mt-1">{item.updated_at}</p>
                                    </div>
                                </div>

                                {/* ACTION BUTTONS */}
                                <div className="flex justify-end gap-3 mt-4">

                                    {/* REVIEW & KONFIRMASI → SELALU BUKA DETAIL */}
                                    <Button
                                        className="bg-black text-white"
                                        onClick={() =>
                                            router.visit(`/lppm/jurnal/${item.id}/detail`)
                                        }
                                    >
                                        Review & Konfirmasi
                                    </Button>

                                    {/* TOLAK */}
                                    <Button
                                        variant="destructive"
                                        disabled={isDone}
                                        className={isDone ? "opacity-50 cursor-not-allowed" : ""}
                                        onClick={() => router.post(route("lppm.jurnal.reject", item.id))}
                                    >
                                        Tolak
                                    </Button>

                                </div>
                            </div>
                        );
                    })}
                </div>

            </div>
        </AppLayout>
    );
}
