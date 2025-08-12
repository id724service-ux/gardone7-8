package main

import (
	"encoding/json"
	"fmt"
	"log"
	"net/http"
	"os"

	"github.com/jaypipes/ghw"
)

type CPU struct { Name string `json:"name"` }

type RAM struct { TotalGB int `json:"total_gb"` }

type GPU struct { Name string `json:"name"` }

type Storage struct { Type string `json:"type"`; SizeGB int `json:"size_gb"` }

type Specs struct {
	CPU     CPU       `json:"cpu"`
	RAM     RAM       `json:"ram"`
	GPU     GPU       `json:"gpu"`
	Storage []Storage `json:"storage"`
}

func readSpecs() Specs {
	cpuInfo, _ := ghw.CPU()
	memInfo, _ := ghw.Memory()
	block, _ := ghw.Block()
	gpuInfo, _ := ghw.GPU()

	cpuName := ""
	if cpuInfo != nil && len(cpuInfo.Processors) > 0 {
		cpuName = cpuInfo.Processors[0].Model
	}
	var totalGB int
	if memInfo != nil && memInfo.TotalUsableBytes > 0 {
		totalGB = int(memInfo.TotalUsableBytes / (1024 * 1024 * 1024))
	}
	gpuName := ""
	if gpuInfo != nil && len(gpuInfo.GraphicsCards) > 0 {
		gpuName = gpuInfo.GraphicsCards[0].DeviceInfo.Product.Name
	}
	var stor []Storage
	if block != nil {
		for _, disk := range block.Disks {
			for _, part := range disk.Partitions {
				// Heuristic: SSD if rotational == false
				stype := "HDD"
				if disk.DriveType.String() == "SSD" { stype = "SSD" }
				sizeGB := int(part.SizeBytes / (1024 * 1024 * 1024))
				if sizeGB > 0 {
					stor = append(stor, Storage{Type: stype, SizeGB: sizeGB})
				}
			}
		}
	}
	return Specs{
		CPU: CPU{Name: cpuName},
		RAM: RAM{TotalGB: totalGB},
		GPU: GPU{Name: gpuName},
		Storage: stor,
	}
}

func main() {
	port := os.Getenv("ULP_PORT")
	if port == "" { port = "64030" }
	mux := http.NewServeMux()
	mux.HandleFunc("/specs", func(w http.ResponseWriter, r *http.Request) {
		// Note: token is not validated here since communication is local only.
		w.Header().Set("Content-Type", "application/json")
		json.NewEncoder(w).Encode(readSpecs())
	})
	addr := fmt.Sprintf("127.0.0.1:%s", port)
	log.Printf("Used Laptop Pricer Desktop Helper listening on %s", addr)
	log.Fatal(http.ListenAndServe(addr, mux))
}