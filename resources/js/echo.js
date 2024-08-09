import Echo from "laravel-echo";
import Pusher from "pusher-js";

window.Pusher = Pusher;

const echo = new Echo({
    broadcaster: "pusher",
    key: "9c8d7181320cf0270043",
    secret: "07a98d1371bd377cc14e",
    app_id: "1847220",
    cluster: "mt1",
    forceTLS: true,
    encrypted: true,
});

export default echo;
