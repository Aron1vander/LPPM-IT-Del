// resources/js/Pages/app/keuangan/index.jsx
import AppLayout from "@/layouts/app-layout";
import { Head, router } from "@inertiajs/react";
import { Button } from "@/components/ui/button";
import { Search, ChevronRight } from "lucide-react";

export default function KeuanganIndex({ journals }) {
    return (
        <AppLayout>
            <Head title="Pengajuan Dana (Keuangan)" />

            <div className="pl-20 pr-10 pt-10 pb-20 w-full">

                <h1 className="text-3xl font-semibold mb-10">
                    Pengajuan Dana – Keuangan
                </h1>

                {/* SEARCH + FILTER */}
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
                    {journals.map((item) => (
                        <div
                            key={item.id}
                            className="w-full max-w-[900px] border rounded-xl bg-white shadow-sm p-4"
                        >
                            <div className="flex justify-between items-start">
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

                                <div className="text-right text-[11px] text-gray-500">
                                    <p>
                                        Status :
                                        {item.is_paid ? (
                                            <span className="text-green-700 font-semibold ml-1">
                                                Dana Sudah Dicairkan
                                            </span>
                                        ) : (
                                            <span className="ml-1">
                                                Menunggu Dicairkan
                                            </span>
                                        )}
                                    </p>
                                    <p className="mt-1">{item.updated_at}</p>
                                </div>
                            </div>

                            {/* ACTION */}
                            <div className="flex justify-end gap-3 mt-4">
                                <Button
                                    className={`text-white ${
                                        item.is_paid
                                            ? "bg-gray-400 cursor-not-allowed opacity-60"
                                            : "bg-black"
                                    }`}
                                    disabled={item.is_paid}
                                    onClick={() =>
                                        !item.is_paid &&
                                        router.visit(`/keuangan/jurnal/${item.id}/detail`)
                                    }
                                >
                                    {item.is_paid ? "Sudah Dicairkan" : "Review & Pencairan"}
                                </Button>
                            </div>
                        </div>
                    ))}
                </div>

            </div>
        </AppLayout>
    );
}
