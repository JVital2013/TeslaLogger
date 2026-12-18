using System;
using System.Threading;
using System.Threading.Tasks;
using NetMQ;
using NetMQ.Sockets;

namespace TeslaLogger
{
    internal class TelemetryConnectionZMQ : TelemetryConnection
    {
        private Car car;
        Thread t;
        CancellationTokenSource cts = new CancellationTokenSource();
        SubscriberSocket zmq = new SubscriberSocket();
        Random r = new Random();

        bool connect;

        void Log(string message)
        {
            car.Log("*** FT-ZMQ: " + message);
        }


        public TelemetryConnectionZMQ(Car car)
        {
            this.car = car;
            if (car == null)
                return;

            parser = new TelemetryParser(car);
            parser.InitFromDB();

            t = new Thread(() => { RunAsync().Wait(); });
            t.Start();
        }

        public override void CloseConnection()
        {
            try
            {
                if (car.FleetAPI)
                    return;

                Log("Telemetry Server close connection!");
                connect = false;
                cts.Cancel();

            }
            catch (Exception ex)
            {
                car.Log("Telemetry CloseConnection " + ex.Message);
            }
        }

        public override void StopConnection()
        {
            try
            {
                Log("Telemetry Server stop connection!");
                connect = false;
                cts.Cancel();
            }
            catch (Exception ex)
            {
                car.Log("Telemetry StopConnection " + ex.Message);
            }
        }

        public override void StartConnection()
        {
            try
            {
                if (connect)
                    return;

                Log("Telemetry Server start connection");
                cts = new CancellationTokenSource();
                connect = true;
            }
            catch (Exception ex)
            {
                Log("Telemetry StartConnection " + ex.Message);
            }
        }

        private async Task RunAsync()
        {
            while (true)
            {
                try
                {
                    while (!connect)
                        Thread.Sleep(1000);

                    ConnectToServer();

                    if (zmq == null)
                        continue;


                    while (true)
                    {
                        Thread.Sleep(100);
                        NetMQMessage message = zmq.ReceiveMultipartMessage();
                        await parser.handleMessageAsync(message[1].ConvertToString());
                    }
                }
                catch (Exception ex)
                {
                    if (!connect && ex.InnerException is TaskCanceledException)
                        System.Diagnostics.Debug.WriteLine("Telemetry Cancel OK");
                    else if (ex.InnerException?.InnerException is System.Net.Sockets.SocketException se)
                    {
                        Log(se.Message);
                    }
                    else if (ex.InnerException?.InnerException != null)
                    {
                        Log(ex.InnerException.Message);
                    }
                    else
                    {
                        Log("Telemetry Exception: " + ex.ToString());
                    }

                    var s = r.Next(30000, 60000);
                    Thread.Sleep(s);
                }
            }
        }


        private void ConnectToServer()
        {
            Log("Connect to Telemetry Server (ZMQ)");

            if (zmq != null)
                zmq.Dispose();

            zmq = null;

            try
            {
                var zmqsubscriber = new SubscriberSocket();
                zmqsubscriber.Connect(ApplicationSettings.Default.TelemetryServerURL);
                zmqsubscriber.Subscribe("");

                zmq = zmqsubscriber;
            }
            catch (Exception ex)
            {
                if (ex is AggregateException ex2)
                {
                    Log("Connect to Telemetry Server (ZMQ) Error: " + ex2.InnerException.Message);
                    Thread.Sleep(60000);
                }
                else
                {
                    Log("Connect to Telemetry Server (ZMQ) Error: " + ex.Message);
                    Thread.Sleep(60000);
                }
            }
        }
    }
}
