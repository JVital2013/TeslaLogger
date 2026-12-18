using System;
using System.Data;
using System.Drawing;
using System.IO;
using System.Linq;
using System.Reflection;
namespace TeslaLogger
{
    public abstract class StaticMapProvider
    {

        public enum MapMode
        {
            Regular,
            Dark
        }

        public enum MapSpecial
        {
            None,
            TripHeatMap,
            TripSpeedMap,
            TripPowerMap
        }

        public enum MapType
        {
            Trip,
            Charge,
            Park
        }

        public enum MapIcon
        {
            Start,
            End,
            Park,
            Charge
        }

        private static StaticMapProvider _StaticMapProvider; // defaults to null

        protected StaticMapProvider()
        {
        }

        public static StaticMapProvider GetSingleton()
        {
            if (_StaticMapProvider == null)
            {
                foreach (Type type in Assembly.GetAssembly(typeof(StaticMapProvider)).GetTypes().Where(myType => myType.IsClass && !myType.IsAbstract && myType.IsSubclassOf(typeof(StaticMapProvider))))
                {
                    Logfile.Log("available MapProvider: " + type);

                    if (type.Name == "OSMMapProvider")
                        continue;

                    StaticMapProvider instanceStaticMapProvider = (StaticMapProvider)Activator.CreateInstance(type);
                    if (instanceStaticMapProvider.UseIt())
                    {
                        _StaticMapProvider = instanceStaticMapProvider;
                    }

                    /*if (type.ToString().Contains(Tools.GetMapProvider()))
                    {
                        _StaticMapProvider = (StaticMapProvider)Activator.CreateInstance(type);
                    }*/
                }
                if (_StaticMapProvider == null)
                {
                    _StaticMapProvider = new OSMMapProvider(); // default
                }
            }
            return _StaticMapProvider;
        }

        public abstract void CreateChargingMap(double lat, double lng, int width, int height, MapMode mapmode, MapSpecial special, string filename);
        public abstract void CreateParkingMap(double lat, double lng, int width, int height, MapMode mapmode, MapSpecial special, string filename);
        public abstract void CreateTripMap(DataTable coords, int width, int height, MapMode mapmode, MapSpecial special, string filename);
        public abstract int GetDelayMS();

        public abstract bool UseIt();

        protected static Tuple<double, double, double, double> DetermineExtent(DataTable coords)
        {
            if (coords != null)
            {
                double min_lat = Convert.ToDouble(coords.Compute("min(lat)", string.Empty), Tools.ciDeDE);
                double min_lng = Convert.ToDouble(coords.Compute("min(lng)", string.Empty), Tools.ciDeDE);
                double max_lat = Convert.ToDouble(coords.Compute("max(lat)", string.Empty), Tools.ciDeDE);
                double max_lng = Convert.ToDouble(coords.Compute("max(lng)", string.Empty), Tools.ciDeDE);
                //Tools.DebugLog($"DetermineExtent {min_lat},{min_lng} {max_lat},{max_lng}");
                return new Tuple<double, double, double, double>(min_lat, min_lng, max_lat, max_lng);
            }
            return null;
        }

        internal static bool MapFileExistsOrIsTooOld(string filename, int days = 90)
        {
            try
            {
                // check file age
                if (File.Exists(filename))
                {
                    if ((DateTime.UtcNow - File.GetLastWriteTimeUtc(filename)).TotalDays > days)
                    {
                        File.Delete(filename);
                        return true;
                    }
                }
                else
                {
                    return true;
                }
            }
            catch (Exception ex)
            {
                Logfile.Log(ex.ToString());
            }
            return false;
        }

    }
}

