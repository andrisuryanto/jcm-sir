import AppLayout from "@/app/layouts/app-layout";

export default function Dashboard() {
    return (
        <AppLayout title="Dashboard">
            <p className="text-sm text-muted-foreground">
                Ringkasan statistik SIR akan ditampilkan di sini.
            </p>
        </AppLayout>
    );
}
