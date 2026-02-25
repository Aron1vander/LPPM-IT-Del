import AppLayout from "@/layouts/app-layout";
import { Button } from "@/components/ui/button";
import { router } from "@inertiajs/react";
import { route } from "ziggy-js";
import { ChevronRight } from "lucide-react";

export default function KaprodiJurnalPage({ journals }) {

    const openReview = (id) => {
        router.visit(route("kaprodi.jurnal.review", id));
    };

    const downloadPaper = (id) => {
        window.open(route("kaprodi.jurnal.download", id), "_blank");
    };

    return (
        <AppLayout>
            <div className="pt-6 pb-24 pl-10 pr-10 w-full">

                <h1 className="text-[22px] font-semibold mb-6">
                    Persetujuan Kaprodi — Pengajuan Dana Jurnal
                </h1>

                {journals.length === 0 && (
                    <div className="text-center text-gray-500 py-10 text-sm">
                        Tidak ada jurnal menunggu persetujuan.
                    </div>
                )}

                <div className="space-y-4">
                    {journals.map((item) => {
                        
                        // ❗ tombol dinonaktifkan jika status sudah disetujui kaprodi atau LPPM
                        const isLocked = item.action_locked;

                        return (
                            <div
                                key={item.id}
                                className="w-[900px] border rounded-xl bg-white shadow-sm p-4"
                            >

                                {/* HEADER ITEM */}
                                <div className="flex justify-between">
                                    
                                    {/* Title & Pengaju */}
                                    <div className="flex items-start gap-3">
                                        <div className="h-8 w-8 rounded-full bg-black flex items-center justify-center">
                                            <ChevronRight className="h-4 w-4 text-white -rotate-90" />
                                        </div>

                                        <div>
                                            <p className="font-medium text-[15px]">
                                                {item.title}
                                            </p>
                                            <p className="text-xs text-gray-500 mt-1">
                                                Pengaju: {item.pengaju}
                                            </p>
                                        </div>
                                    </div>

                                    {/* STATUS */}
                                    <div className="text-right text-[11px] text-gray-500">
                                        <p>
                                            Status:{" "}
                                            {isLocked ? (
                                                <span className="text-green-600 font-semibold">
                                                    Sudah Disetujui / Selesai
                                                </span>
                                            ) : (
                                                item.status
                                            )}
                                        </p>
                                        <p className="mt-1">{item.updated_at}</p>
                                    </div>
                                </div>

                                {/* ACTION BUTTONS */}
                                <div className="flex justify-end gap-3 mt-4">

                                    <Button
                                        variant="secondary"
                                        onClick={() => openReview(item.id)}
                                        disabled={isLocked}
                                    >
                                        Review Artefak
                                    </Button>

                                    <Button
                                        variant="secondary"
                                        onClick={() => downloadPaper(item.id)}
                                        disabled={isLocked}
                                    >
                                        Download Paper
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
