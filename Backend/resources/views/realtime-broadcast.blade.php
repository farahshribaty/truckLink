<!DOCTYPE html>
<html>
<head>
    <title>📦 MarketPlace Socket Test</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <script src="https://cdn.jsdelivr.net/npm/axios/dist/axios.min.js"></script>
    <script src="https://js.pusher.com/7.2/pusher.min.js"></script>

    <style>
        body { font-family: sans-serif; padding: 20px; background: #f9f9f9; }
        .box {
            padding: 20px;
            background: white;
            border-radius: 12px;
            box-shadow: 0 0 10px #ddd;
            margin-bottom: 15px;
        }
    </style>
</head>
<body>

    <h1>🚚 New Shipment Request Monitor</h1>
    <div id="shipments"></div>

    <script>
        const companyId = 1;

        const pusher = new Pusher('5e1d90d0dd1787d3dd27', {
            cluster: 'us2',
            authEndpoint: "https://backend.test/broadcasting/auth",
            auth: {
                headers: {
                    'Authorization': 'Bearer eyJ0eXAiOiJKV1QiLCJhbGciOiJSUzI1NiJ9.eyJhdWQiOiIxIiwianRpIjoiZWU4OGViYzI2ZjgyMTllMzYxMmEyZmE5MDA5MWVjYzQ5MTE0ZGQ5YWRmYzZmODY0YWMwMDYxODg2YTNlNGJhMzRiYjFlYWJhMThhZWQyYTciLCJpYXQiOjE3NTUyNjY0NDYuOTMyNjAzLCJuYmYiOjE3NTUyNjY0NDYuOTMyNjA1LCJleHAiOjE3NjMyMTUyNDYuOTI2MzQ2LCJzdWIiOiIxIiwic2NvcGVzIjpbXX0.PTASYJEU6jjsw7rtqN3wmbRG1iRiz-XWtVObhZBla2qrbwYPcmtH03djhy5I_sv9R2nm61bWy1v9gtfd1O0IfYVWnPcBXUkX2p6vhiBwuPl-IQBYCX3V-Sr6i3ZNxgxyHr3P9hylT51Fu3JWQkgv9eKXw5eKWZX_CrRJKsKXMH7dE-wTV_R_mivOKNEdowSTQ6u12MjhyDtB_ZO2UvNYDHaRaT2sm4k89Cgy_Klzx0Fomk1feKskKx3Et8PPl5iDpkVGd_RorfoZ_jzOxz-U3-M1zi4yuFT6dmoc8xuHAnZyGhemD_TVvekMjqjtt3_mLdt_vRLqYzm4evDHvIHjlZ0Ad4AN-MNcpRgfLzooFwzLaxzdesi0hbZ6FjqDS6KC3Qds4MjyhXj9Wp0-DC_G85KrxWHPSdpl-dR5AdPUo-6AmDkGutQY_bDc4-MyQMKyOOKdQiAHnO79C0-ZeI-CCYhG7UQGjkvyrIPhMbt0sc0iMDV8nWpc7OvWbwQuMHkN9Ex2weM0usTLb-8wNsiGzZ_yUup73ql1GMwXADGYzag3AbXCtDbipUr0G_-G9SfNIXfo6DCwitUnwLgj5cBVBWNvchera0-uiRZhz67sG7yXF1xNESdqhW4mZ2KptXWfNq9nrhX33DNAFTrU11IMw3k8ytjP1W1F3w6dZR_s7zc',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                }
            },
            forceTLS: true
        });

        const channelName = `private-marketPlace.shipping.${companyId}`;

        const channel = pusher.subscribe(channelName);

        channel.bind('pusher:subscription_succeeded', () => {
            console.log(`✅ Subscribed to ${channelName}`);
        });

        channel.bind('pusher:subscription_error', (err) => {
            console.error('❌ Subscription error:', err);
        });

        channel.bind('shipment-request.created', function(data) {
            console.log("📦 New Shipment:", data);

            const box = document.createElement('div');
            box.className = 'box';

            box.innerHTML = `
                <strong>ID:</strong> ${data.id}<br>
                <strong>Factory:</strong> ${data.factoryName}<br>
                <strong>From:</strong> ${data.fromCity.name}<br>
                <strong>To:</strong> ${data.toCity.name}<br>
                <strong>Instant:</strong> ${data.instantDelivery ? 'Yes' : 'No'}<br>
                <img src="${data.factoryImage}" width="100">
            `;

            document.getElementById('shipments').prepend(box);
        });
    </script>

</body>
</html>
