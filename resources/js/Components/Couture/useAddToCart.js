import { router, usePage } from "@inertiajs/vue3";
import Swal from "sweetalert2";

const toast = (icon, title) =>
    Swal.fire({
        toast: true,
        icon,
        title,
        position: "top-end",
        showConfirmButton: false,
        timer: 3000,
        timerProgressBar: true,
        iconColor: "#111111",
    });

// Shared "add to bag" action. `data` carries the chosen variation: { variant_id }
export function useAddToCart() {
    const page = usePage();

    return (product, data = {}) => {
        router.post(route("cart.store", product), data, {
            preserveScroll: true,
            onSuccess: () => {
                if (page.props.flash?.error) toast("error", page.props.flash.error);
                else if (page.props.flash?.success) toast("success", page.props.flash.success);
            },
        });
    };
}
