import AppLayout from "@/layouts/app-layout";
import { Progress } from "@/components/ui/progress";
import { ChevronRight } from "lucide-react";
import { router } from "@inertiajs/react";
import { route } from "ziggy-js";

export default function DaftarJurnalPage({ journals }) {

    const openJournal = (journal) => {
        let step = journal.last_step + 1;

        // ❌ step-5 butuh parameter {review}, jadi jangan pernah dibuka dari daftar
        if (step === 5) {
            return router.visit(
                route("registrasi.jurnal.step6", { journal: journal.id })
            );
        }

        // Step 6
        if (journal.last_step === 6) {
            return router.visit(route("registrasi.jurnal.step7", { journal: journal.id }));
        }

        // Step 7
        if (journal.last_step === 7) {
            return router.visit(route("registrasi.jurnal.step8", { journal: journal.id }));
        }

        // Step 8
        if (journal.last_step === 8) {
            return router.visit(route("registrasi.jurnal.step9", { journal: journal.id }));
        }

           // Step 9
        if (journal.last_step === 9) {
            return router.visit(route("registrasi.jurnal.step10", { journal: journal.id }));
        }

        // Batas aman: kalau di luar range 1–6, fallback ke step1 
        if (step < 1 ) {
            step = 1;
        }

        return router.visit(
            route(`registrasi.jurnal.step${step}`, { journal: journal.id })
        );
    };

    return (
        <AppLayout>
            {/* WRAPPER LEBIH KE ATAS & KE KIRI */}
            <div className="pt-6 pb-24 pl-10 pr-10 w-full">

                {/* TITLE */}
                <h1 className="text-[22px] font-semibold mb-4">Daftar Jurnal</h1>

                {/* EMPTY STATE */}
                {journals.length === 0 && (
                    <div className="text-center text-gray-500 py-10 text-sm">
                        Belum ada jurnal yang diajukan
                    </div>
                )}

                {/* LIST */}
                <div className="space-y-4">
                    {journals.map((item, i) => (
                        <div
                            key={i}
                            onClick={() => openJournal(item)}
                            className="
                                w-[850px]
                                border rounded-xl bg-white shadow-sm
                                cursor-pointer hover:bg-gray-50 transition
                                p-4
                            "
                        >
                            {/* TOP */}
                            <div className="flex justify-between">
                                {/* LEFT */}
                                <div className="flex items-start gap-3">
                                    <div className="h-8 w-8 rounded-full bg-black flex items-center justify-center">
                                        <ChevronRight className="h-4 w-4 text-white -rotate-90" />
                                    </div>

                                    <div>
                                        <p className="font-medium text-[15px]">
                                            {item.title}
                                        </p>
                                        <p className="text-xs text-gray-500 mt-1">
                                            {item.pengaju}
                                        </p>
                                    </div>
                                </div>

                                {/* RIGHT */}
                                <div className="text-right text-[11px] text-gray-500">
                                    <p>Status : {item.status}</p>
                                    <p className="mt-1">{item.updated_at}</p>
                                </div>
                            </div>

                            {/* PROGRESS */}
                            <div className="mt-3 flex items-center gap-2">
                                <span className="text-xs w-8">{item.progress}%</span>

                                <Progress
                                    value={item.progress}
                                    className="flex-1 h-[6px] rounded-full"
                                />

                                <span className="text-xs w-10 text-right">100%</span>
                            </div>
                        </div>
                    ))}
                </div>

                {/* FLOATING ADD BUTTON */}
                <button
                    onClick={() => router.visit(route("registrasi.jurnal.step1"))}
                    className="
                        fixed bottom-10 right-10
                        h-16 w-16 rounded-full font-light
                        border border-black bg-white shadow-md
                        flex items-center justify-center
                        text-4xl hover:scale-105 transition
                    "
                >
                    +
                </button>
            </div>
        </AppLayout>
    );
}
