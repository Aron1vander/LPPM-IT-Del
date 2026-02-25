import AppLayout from "@/layouts/app-layout";
import { Card } from "@/components/ui/card";
import { Button } from "@/components/ui/button";
import { Link } from "@inertiajs/react";

export default function Success({ status }) {

    const ok = status === "ok";

    return (
        <AppLayout>
            <div className="fixed inset-0 flex items-center justify-center bg-black/20 backdrop-blur-sm">
                <Card className="p-12 w-[600px] text-center">

                    <p className="text-xl font-semibold mb-6">
                        {ok
                            ? "Berhasil Upload Bukti Bahwa Dana Sudah Dicairkan!"
                            : "Gagal Upload Bukti Transfer!"
                        }
                    </p>

                    <p className="mb-8">
                        {ok
                            ? "Informasi lebih lanjut akan dikirim ke LPPM dan Dosen pengaju"
                            : "Silakan ulangi proses upload atau hubungi admin"
                        }
                    </p>

                    <Link href={route("registrasi.pembayaran")}>
                        <Button>OK</Button>
                    </Link>
                </Card>
            </div>
        </AppLayout>
    );
}
